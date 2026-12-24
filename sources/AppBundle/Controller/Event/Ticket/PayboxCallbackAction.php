<?php

declare(strict_types=1);

namespace AppBundle\Controller\Event\Ticket;

use AppBundle\Controller\Event\EventActionHelper;
use AppBundle\Event\Invoice\EventInvoiceMailer;
use AppBundle\Event\Invoice\TicketPaymentAmount;
use AppBundle\Email\Emails;
use AppBundle\Email\Mailer\MailUser;
use AppBundle\Event\Model\Repository\InvoiceRepository;
use AppBundle\Event\Entity\Repository\InscriptionRepository;
use AppBundle\Payment\PayboxResponse;
use AppBundle\Payment\PayboxInvalidSignatureException;
use AppBundle\Payment\PayboxResponseFactory;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelEvents;
use AppBundle\Event\Enum\InscriptionEtat;
use AppBundle\Event\Enum\InscriptionFacturation;

/**
 * Action vers laquelle paybox post les résultats du paiement en serveur à serveur
 */
final class PayboxCallbackAction extends AbstractController
{
    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly Emails $emails,
        private readonly InvoiceRepository $invoiceRepository,
        private readonly InscriptionRepository $inscriptionRepository,
        private readonly EventActionHelper $eventActionHelper,
        private readonly EventInvoiceMailer $invoiceMailer,
        private readonly PayboxResponseFactory $payboxResponseFactory,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(string $eventSlug, Request $request): Response
    {
        try {
            $payboxResponse = $this->payboxResponseFactory->createFromSignedRequest($request);
        } catch (PayboxInvalidSignatureException) {
            $this->logger->warning('Paybox: retour de paiement de billetterie refusé, signature invalide');

            return new Response('', Response::HTTP_FORBIDDEN);
        }

        $event = $this->eventActionHelper->getEvent($eventSlug);
        $invoice = $this->invoiceRepository->getByReference($payboxResponse->getCmd());

        if ($invoice === null || (int) $invoice->getForumId() !== $event->getId()) {
            throw $this->createNotFoundException(sprintf('No invoice with this reference: "%s"', $payboxResponse->getCmd()));
        }

        $paymentStatus = InscriptionEtat::ErreurPaiement;
        $invoiceStatus = InscriptionFacturation::AEnvoyer;
        if ($payboxResponse->isSuccessful()) {
            $expectedTotal = (int) round(TicketPaymentAmount::forInvoice($event, $invoice) * 100);
            if ($payboxResponse->getTotal() !== $expectedTotal) {
                $this->logger->error('Paybox: montant réglé différent du montant de la facture', [
                    'cmd' => $payboxResponse->getCmd(),
                    'total' => $payboxResponse->getTotal(),
                    'expected' => $expectedTotal,
                ]);

                return new Response();
            }

            $paymentStatus = InscriptionEtat::Reglee;
            $invoiceStatus = InscriptionFacturation::Envoyee;
        } elseif ($payboxResponse->getStatus() === PayboxResponse::STATUS_DUPLICATE) {
            // Designe un paiement deja effectue : on a surement deja eu le retour donc on s'arrete
            return new Response();
        } elseif ($payboxResponse->getStatus() === PayboxResponse::STATUS_CANCELED) {
            $paymentStatus = InscriptionEtat::Annulee;
        } elseif ($payboxResponse->isErrorCode()) {
            $paymentStatus = InscriptionEtat::PaiementRefuse;
        }
        $invoice
            ->setStatus($paymentStatus->value)
            ->setPaymentDate(new \DateTime())
            ->setAuthorization($payboxResponse->getAuthorizationId())
            ->setTransaction($payboxResponse->getTransactionId())
        ;
        $this->invoiceRepository->save($invoice);
        $tickets = $this->inscriptionRepository->getByReference((string) $invoice->getReference());

        if ($paymentStatus === InscriptionEtat::Reglee) {
            $this->invoiceMailer->send($invoice->getReference());
        }

        foreach ($tickets as $ticket) {
            $ticket->status = $paymentStatus;
            $ticket->invoiceStatus = $invoiceStatus;
            $this->inscriptionRepository->save($ticket);

            if ($paymentStatus === InscriptionEtat::Reglee) {
                $this->eventDispatcher->addListener(KernelEvents::TERMINATE, function () use ($event, $ticket): int {
                    $this->emails->sendInscription($event, new MailUser($ticket->email, $ticket->getLabel()));
                    return 1;
                });
            }
        }
        return new Response();
    }
}
