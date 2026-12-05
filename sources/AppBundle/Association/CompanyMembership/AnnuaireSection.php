<?php

declare(strict_types=1);

namespace AppBundle\Association\CompanyMembership;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Enum\NiveauSponsoring;

/**
 * Une section de l'annuaire : les sponsors d'un niveau, ou les entreprises adhérentes non mises en avant (niveau null).
 */
final readonly class AnnuaireSection
{
    /**
     * @param list<CompanyMember> $entreprises
     */
    public function __construct(
        public ?NiveauSponsoring $niveau,
        public array $entreprises,
    ) {}
}
