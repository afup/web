<?php

declare(strict_types=1);

namespace AppBundle\Event\Ticket;

use AppBundle\Event\Model\InvoiceFactory;
use AppBundle\Event\Entity\Repository\SponsorTicketRepository;
use AppBundle\Event\Model\Repository\InvoiceRepository;
use AppBundle\Event\Entity\Repository\InscriptionRepository;
use AppBundle\Event\Entity\SponsorTicket;
use AppBundle\Event\Entity\Inscription;
use Doctrine\DBAL\Exception as DBALException;
use Doctrine\ORM\EntityManagerInterface;

class SponsorTicketHelper
{
    public function __construct(
        private readonly InvoiceFactory $invoiceFactory,
        private readonly InvoiceRepository $invoiceRepository,
        private readonly InscriptionRepository $inscriptionRepository,
        private readonly SponsorTicketRepository $sponsorTicketRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function addTicketToSponsor(SponsorTicket $sponsorTicket, Inscription $ticket, bool $isNewTicket): void
    {
        $invoice = $this->invoiceFactory->createInvoiceFromSponsorTicket($sponsorTicket);

        // La facture (Ting) et l'inscription (Doctrine) n'utilisent pas la même connexion :
        // la facture sponsor est partagée par toutes les inscriptions du token, elle n'est donc pas supprimée en cas d'échec
        $this->invoiceRepository->save($invoice);

        // Le compteur d'invitations et l'inscription sont écrits dans la même transaction :
        // en cas d'échec, les deux sont annulés
        $this->entityManager->wrapInTransaction(static function (EntityManagerInterface $entityManager) use ($sponsorTicket, $ticket, $isNewTicket): void {
            if ($isNewTicket) {
                $sponsorTicket->usedInvitations++;
                $entityManager->persist($sponsorTicket);
            }
            $entityManager->persist($ticket);
        });
    }

    public function removeTicketFromSponsor(SponsorTicket $sponsorTicket, Inscription $ticket): void
    {
        $invoice = $this->invoiceFactory->createInvoiceFromSponsorTicket($sponsorTicket);
        if ($invoice->getReference() !== $ticket->reference) {
            throw new \RuntimeException('Erreur: le ticket n\'est pas rattaché à ce token');
        }
        try {
            $this->inscriptionRepository->delete($ticket);
        } catch (DBALException) {
            return;
        }

        // Libérée seulement après la suppression de l'inscription :
        // si cette écriture échoue, le compteur surestime, sans risque de dépasser le quota
        $sponsorTicket->usedInvitations--;
        $this->sponsorTicketRepository->save($sponsorTicket);
    }

    public function doesTicketBelongsToSponsor(SponsorTicket $sponsorTicket, Inscription $ticket): bool
    {
        $invoice = $this->invoiceFactory->createInvoiceFromSponsorTicket($sponsorTicket);
        return $ticket->reference === $invoice->getReference();
    }

    /**
     * @return list<Inscription>
     */
    public function getRegisteredTickets(SponsorTicket $sponsorTicket): array
    {
        $invoice = $this->invoiceFactory->createInvoiceFromSponsorTicket($sponsorTicket);
        return $this->inscriptionRepository->getByReference((string) $invoice->getReference());
    }
}
