<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Event\Ticket;

use AppBundle\Event\AdminEventSelection;
use AppBundle\Event\Entity\Repository\BilleteriePriveeRepository;
use AppBundle\Event\Entity\Repository\TicketSpecialPriceRepository;
use AppBundle\Event\Entity\Repository\TicketTypeRepository;
use AppBundle\Event\Model\Event;
use AppBundle\Event\Model\EventStats;
use AppBundle\Event\Model\Repository\EventStatsRepository;
use AppBundle\Event\Entity\Repository\InscriptionRepository;
use AppBundle\Event\Model\Repository\InvoiceRepository;
use AppBundle\Event\Model\TicketAggregate;
use AppBundle\Event\Ticket\TicketOffers;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use AppBundle\Event\Enum\TypeInscription;

#[IsGranted('ROLE_EVENT_READER')]
class IndexAction extends AbstractController
{
    public function __construct(
        private readonly EventStatsRepository $eventStatsRepository,
        private readonly InscriptionRepository $inscriptionRepository,
        private readonly TicketOffers $ticketOffer,
        private readonly BilleteriePriveeRepository $billeteriePriveeRepository,
        private readonly TicketSpecialPriceRepository $ticketSpecialPriceRepository,
        private readonly FormFactoryInterface $formFactory,
        private readonly TicketTypeRepository $ticketTypeRepository,
        private readonly InvoiceRepository $invoiceRepository,
    ) {}

    public function __invoke(Request $request, AdminEventSelection $eventSelection): Response
    {
        $event = $eventSelection->event;
        $data = [
            'id' => $event->getId(),
        ];
        $filterForm = $this->filterForm($data);
        $filterForm->handleRequest($request);

        if ($filterForm->isSubmitted() && $filterForm->isValid()) {
            $data = $filterForm->getData();
            $data = array_filter($data);
        }
        $data['sort_key'] ??= 'date';
        $sortDirection = $data['sort_direction'] ?? null;
        if (!is_string($sortDirection) || !in_array($sortDirection, ['asc', 'desc'], true)) {
            $sortDirection = 'desc';
        }
        $data['sort_direction'] = $sortDirection;

        $statistics = $this->eventStatsRepository->getStats($event->getId());
        $tickets = $this->invoiceRepository->enrichTicketAggregates(
            $this->ticketTypeRepository->enrichTicketAggregates($this->inscriptionRepository->getByEventWithAll(
                event: $event,
                search: $data['filter'] ?? null,
                sortKey: $data['sort_key'],
                sortDirection: $sortDirection,
            )),
        );
        $computed = $this->computeStatistics($statistics, $event);
        $specialPriceLabels = $this->getSpecialPriceLabels($tickets);

        return $this->render('admin/event/ticket/index.html.twig', [
            'event' => $event,
            'event_select_form' => $eventSelection->selectForm(),
            'statistics' => $statistics,
            'tickets' => $tickets,
            'computed' => $computed,
            'special_price_labels' => $specialPriceLabels,
            'filter_form' => $filterForm,
            'filter' => $data,
        ]);
    }

    /**
     * Libellé explicite du tarif spécial lié à chaque inscription concernée
     * (billetterie privée prioritaire sur le token visiteur).
     *
     * @param array<TicketAggregate> $tickets
     * @return array<string, string> Libellé par token
     */
    private function getSpecialPriceLabels(array $tickets): array
    {
        $tokens = [];
        foreach ($tickets as $aggregate) {
            if (
                $aggregate->ticketType?->id === TypeInscription::PrixSpecial->value
                && $aggregate->ticket->specialPriceToken !== null
            ) {
                $tokens[] = $aggregate->ticket->specialPriceToken;
            }
        }

        if ($tokens === []) {
            return [];
        }

        $labels = [];
        foreach ($this->billeteriePriveeRepository->findByTokens($tokens) as $billeteriePrivee) {
            $labels[$billeteriePrivee->token] = sprintf('Billeterie privée - %s', $billeteriePrivee->nom);
        }

        foreach ($this->ticketSpecialPriceRepository->findByTokens($tokens) as $ticketSpecialPrice) {
            if (array_key_exists($ticketSpecialPrice->token, $labels)) {
                continue;
            }
            $labels[$ticketSpecialPrice->token] = sprintf('Token visiteurs - %s', $ticketSpecialPrice->description);
        }

        return $labels;
    }

    private function computeStatistics(EventStats $statistics, Event $event): array
    {
        $computed = [];
        $offers = $this->ticketOffer->getAllOffersForEvent($event);

        foreach ($offers as $ticketType => $ticketOffer) {

            $registered = $statistics->ticketType->registered[$ticketType] ?? 0;
            $confirmed = $statistics->ticketType->confirmed[$ticketType] ?? 0;
            $paying = $statistics->ticketType->paying[$ticketType] ?? 0;
            $realAmount = $statistics->ticketType->realAmounts[$ticketType] ?? 0.0;
            $amount = $realAmount;

            // Plusieurs montants distincts sur le tarif spécial : pas de prix unitaire trompeur,
            // le détail est à consulter sur la page des billetteries privées
            $multiplePrices = (int) $ticketType === TypeInscription::PrixSpecial->value
                && $statistics->ticketType->specialPriceDistinctAmounts > 1;

            if ($registered) {
                $computed[$ticketType] = [
                    'label' => $ticketOffer->name,
                    'registered' => $registered,
                    'confirmed' => $confirmed,
                    'paying' => $paying,
                    'amount' => $multiplePrices ? null : ($paying > 0 && $realAmount > 0 ? round($realAmount / $paying, 2) : $ticketOffer->price),
                    'payingAmount' => $amount,
                    'availableTickets' => $ticketOffer->availableTickets,
                ];
            }
        }

        return $computed;
    }

    private function filterForm(array $data): FormInterface
    {
        return $this->formFactory->createNamedBuilder('', FormType::class, $data, [
            'csrf_protection' => false,
        ])
            ->setMethod('GET')
            ->add('filter', TextType::class, ['required' => false])
            ->add('id', HiddenType::class, ['required' => false])
            ->add('sort_key', HiddenType::class, ['required' => false])
            ->add('sort_direction', HiddenType::class, ['required' => false])
            ->add('submit', SubmitType::class)
            ->getForm();
    }
}
