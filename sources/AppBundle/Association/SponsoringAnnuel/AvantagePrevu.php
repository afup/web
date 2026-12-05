<?php

declare(strict_types=1);

namespace AppBundle\Association\SponsoringAnnuel;

use AppBundle\Association\Enum\AvantageSponsoring;

/**
 * Quantité d'un avantage prévue par un niveau de sponsoring.
 */
final readonly class AvantagePrevu
{
    public function __construct(
        public AvantageSponsoring $avantage,
        public int $quantite,
    ) {}
}
