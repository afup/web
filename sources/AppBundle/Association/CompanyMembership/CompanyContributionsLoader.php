<?php

declare(strict_types=1);

namespace AppBundle\Association\CompanyMembership;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Event\Talk\PublishedTalkRepository;

/**
 * Les contributions d'une entreprise, en quatre requêtes quel que soit le nombre de personnes rattachées.
 */
readonly class CompanyContributionsLoader
{
    public function __construct(
        private CompanyContributionsRepository $companyContributionsRepository,
        private PublishedTalkRepository $publishedTalkRepository,
    ) {}

    public function load(CompanyMember $companyMember): CompanyContributions
    {
        $companyId = $companyMember->id;
        $emails = $this->companyContributionsRepository->getActiveMemberEmails($companyId);

        return new CompanyContributions(
            $this->companyContributionsRepository->countActiveMembers($companyId),
            $this->companyContributionsRepository->getAttendedEvents($companyId, $emails),
            $this->publishedTalkRepository->getTalksBySpeakerEmails($emails),
        );
    }
}
