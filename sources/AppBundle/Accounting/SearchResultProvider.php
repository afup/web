<?php

declare(strict_types=1);

namespace AppBundle\Accounting;

use AppBundle\Accounting\Entity\Repository\InvoicingRepository;
use AppBundle\Association\Entity\Repository\CompanyMemberRepository;
use AppBundle\Event\Model\Repository\InvoiceRepository;
use AppBundle\Event\Entity\Repository\InscriptionRepository;
use AppBundle\MembershipFee\Entity\Repository\CotisationRepository;

class SearchResultProvider
{
    public function __construct(
        private readonly CotisationRepository $subscriptionRepository,
        private readonly CompanyMemberRepository $companyMemberRepository,
        private readonly InscriptionRepository $inscriptionRepository,
        private readonly InvoiceRepository $invoiceRepository,
        private readonly InvoicingRepository $invoicingRepository,
    ) {}

    /** @return array<string, mixed> */
    public function getResultsForQuery(string $query): array
    {
        if ($query === '') {
            return [];
        }

        $companyMembers = $this->companyMemberRepository->searchCompanyMemberSubscriptions($query);
        $members = $this->subscriptionRepository->searchMemberSubscriptions($query);
        $eventsRegistrations = $this->inscriptionRepository->searchAllPastEvents($query);
        $eventsInvoices = $this->invoiceRepository->searchAllPastEventsInvoices($query);
        $invoices = $this->invoicingRepository->searchAllQuotesAndInvoices($query);

        return [
            'companyMembers' => $companyMembers,
            'members' => $members,
            'eventsRegistrations' => $eventsRegistrations,
            'eventsInvoices' => $eventsInvoices,
            'invoices' => $invoices,
        ];
    }
}
