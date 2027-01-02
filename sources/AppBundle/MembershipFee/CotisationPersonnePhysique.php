<?php

declare(strict_types=1);

namespace AppBundle\MembershipFee;

use AppBundle\MembershipFee\Entity\Cotisation;

/**
 * Cotisation accompagnée de l'identité du membre, absente si son compte a été supprimé.
 */
final readonly class CotisationPersonnePhysique
{
    public function __construct(
        public Cotisation $cotisation,
        public ?string $nom,
        public ?string $prenom,
        public ?string $email,
        public ?string $login,
    ) {}
}
