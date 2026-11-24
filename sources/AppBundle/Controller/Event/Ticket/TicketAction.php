<?php

declare(strict_types=1);

namespace AppBundle\Controller\Event\Ticket;

use AppBundle\Event\Model\Event;
use Afup\Site\Utils\Vat;
use AppBundle\Event\Invoice\EventInvoiceReferenceGenerator;
use AppBundle\Association\MemberType;
use AppBundle\Association\Model\User;
use AppBundle\Controller\Event\EventActionHelper;
use AppBundle\Event\Entity\BilleteriePrivee;
use AppBundle\Event\Entity\Repository\BilleteriePriveeRepository;
use AppBundle\Event\Model\Invoice;
use AppBundle\Event\Entity\Repository\TicketEventTypeRepository;
use AppBundle\Event\Entity\Repository\InscriptionRepository;
use AppBundle\Event\Invoice\InvoiceService;
use AppBundle\Event\Entity\Inscription;
use AppBundle\Event\Ticket\PurchaseTypeFactory;
use AppBundle\Security\Authentication;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class TicketAction extends AbstractController
{
    public function __construct(
        private readonly PurchaseTypeFactory $purchaseTypeFactory,
        private readonly InvoiceService $invoiceService,
        private readonly InscriptionRepository $inscriptionRepository,
        private readonly EventActionHelper $eventActionHelper,
        private readonly TicketEventTypeRepository $ticketEventTypeRepository,
        private readonly BilleteriePriveeRepository $billeteriePriveeRepository,
        private readonly EventInvoiceReferenceGenerator $referenceGenerator,
        private readonly Authentication $authentication,
    ) {}

    public function __invoke($eventSlug, Request $request): Response
    {
        $event = $this->eventActionHelper->getEvent($eventSlug);

        [$billeteriePrivee, $billeteriePriveeExpirée] = $this->getBilleteriePriveeFromSession($request, $event);
        if ($billeteriePriveeExpirée || ($event->getDateEndSales() < new \DateTime() && $billeteriePrivee === null)) {
            return $this->render('event/ticket/sold_out.html.twig', ['event' => $event]);
        }

        $placesRestantes = null;
        if ($billeteriePrivee !== null) {
            $placesRestantes = $billeteriePrivee->getPlacesRestantes(
                $this->billeteriePriveeRepository->countPlacesPrisesParToken($billeteriePrivee->token),
            );
            if ($placesRestantes <= 0) {
                return $this->render('event/ticket/sold_out.html.twig', ['event' => $event]);
            }
        }

        $purchaseFactory = $this->purchaseTypeFactory;

        $user = $this->authentication->getAfupUserOrNull();

        $purchaseForm = $purchaseFactory->getPurchaseForUser($event, $user, $request->query->has('token') ? $request->query->getString('token') : null, $billeteriePrivee, $placesRestantes);

        $purchaseForm->handleRequest($request);

        if ($purchaseForm->isSubmitted() && $purchaseForm->isValid()) {
            /**
             * @var Invoice $invoice
             */
            $invoice = $purchaseForm->getData();

            /**
             * @var Inscription[] $tickets
             */
            $tickets = array_slice($invoice->getTickets(), 0, $purchaseForm->get('nbPersonnes')->getData());
            $tickets[0]->companyCitation = (bool) $purchaseForm->get('companyCitation')->getData();
            $tickets[0]->newsletter = (bool) $purchaseForm->get('newsletterAfup')->getData();

            if ($billeteriePrivee !== null) {
                // Re-vérification du quota au moment de la prise des places
                $placesPrises = $this->billeteriePriveeRepository->countPlacesPrisesParToken($billeteriePrivee->token);
                if ($placesPrises + count($tickets) > $billeteriePrivee->maxPlaces) {
                    return $this->render('event/ticket/sold_out.html.twig', ['event' => $event]);
                }
            }

            $memberId = null;
            $memberType = null;
            if ($user instanceof User) {
                $memberId = $user->getId();
                $memberType = MemberType::MemberPhysical->value;
                if ($user->isMemberForCompany()) {
                    $memberId = $user->getCompanyId();
                    $memberType = MemberType::MemberCompany->value;
                }
            }

            foreach ($tickets as $ticket) {
                if ($ticket->ticketEventType?->ticketType !== null
                    && $ticket->ticketEventType->ticketType->isRestrictedToMembers
                    && $memberId !== null) {
                    $ticket->memberId = (int) $memberId;
                    $ticket->memberType = $memberType;
                }
            }

            $invoice->setTickets($tickets);

            $reference = $this->referenceGenerator->generate($event->getId(), $invoice->getLabel());
            $invoice->setReference($reference);
            $this->invoiceService->saveWithTickets($invoice);

            // La commande est créée : on retire uniquement le token de billetterie privée de la session
            $request->getSession()->remove('billeterie_privee_token');

            return $this->redirectToRoute('ticket_payment', ['eventSlug' => $eventSlug, 'invoiceRef' => $invoice->getReference()]);
        }

        $totalOfSoldTicketsByMember = 0;
        if ($user !== null) {
            $totalOfSoldTicketsByMember = $this->inscriptionRepository->getTotalOfSoldTicketsByMember(
                $user->isMemberForCompany() ? MemberType::MemberCompany->value : MemberType::MemberPhysical->value,
                (int) ($user->isMemberForCompany() ? $user->getCompanyId() : $user->getId()),
                (int) $event->getId(),
            );
        }

        return $this->render('event/ticket/ticket.html.twig', [
            'event' => $event,
            'ticketForm' => $purchaseForm->createView(),
            'nbPersonnes' => $purchaseForm->get('nbPersonnes')->getData(), // If there is an error, this will open all fields
            'maxNbPersonnes' => count($purchaseForm->getData()->getTickets()),
            'isSubjectedToVat' => Vat::isSubjectedToVat(new \DateTime('now')),
            'hasPricesDefinedWithVat' => $event->hasPricesDefinedWithVat(),
            'soldTicketsForMember' => $totalOfSoldTicketsByMember,
            'hasMembersTickets' => $this->ticketEventTypeRepository->doesEventHasRestrictedToMembersTickets($event, true, TicketEventTypeRepository::REMOVE_PAST_TICKETS),
        ]);
    }

    /**
     * Charge la billeterie privée depuis la session.
     * @return array{0: BilleteriePrivee|null, 1: bool} La billeterie, et true si elle existe mais sa fenêtre de vente est passée
     */
    private function getBilleteriePriveeFromSession(Request $request, Event $event): array
    {
        $token = $request->getSession()->get('billeterie_privee_token');
        if (!is_string($token)) {
            return [null, false];
        }

        $billeteriePrivee = $this->billeteriePriveeRepository->findOneByToken($token);
        if ($billeteriePrivee === null || $billeteriePrivee->eventId !== $event->getId()) {
            $request->getSession()->remove('billeterie_privee_token');
            return [null, false];
        }

        $now = new \DateTimeImmutable();
        if ($billeteriePrivee->dateDebut > $now || $billeteriePrivee->dateFin < $now) {
            return [null, true];
        }

        return [$billeteriePrivee, false];
    }
}
