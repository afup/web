<?php

declare(strict_types=1);

namespace AppBundle\Association\Enum;

use AppBundle\Association\SponsoringAnnuel\AvantagePrevu;

/**
 * Déclaré du plus haut au plus bas : l'ordre des cas est celui des sections de l'annuaire.
 */
enum NiveauSponsoring: string
{
    case Or = 'or';
    case Argent = 'argent';
    case Bronze = 'bronze';
    case Chocolat = 'chocolat';

    public function label(): string
    {
        return match ($this) {
            self::Or => 'Or',
            self::Argent => 'Argent',
            self::Bronze => 'Bronze',
            self::Chocolat => 'Chocolat',
        };
    }

    /**
     * Avantages inclus dans le niveau, dans l'ordre d'affichage.
     *
     * @return list<AvantagePrevu>
     */
    public function getAvantagesPrevus(): array
    {
        $avantagesPrevus = [];
        foreach (AvantageSponsoring::cases() as $avantage) {
            $quantite = $avantage->getQuantitePrevue($this);
            if ($quantite > 0) {
                $avantagesPrevus[] = new AvantagePrevu($avantage, $quantite);
            }
        }

        return $avantagesPrevus;
    }

    /**
     * Mis en avant en tête de l'annuaire des entreprises : à partir du niveau Bronze.
     */
    public function isMisEnAvantDansAnnuaire(): bool
    {
        return $this !== self::Chocolat;
    }

    /**
     * Plus le rang est petit, plus le niveau est haut.
     */
    public function getRang(): int
    {
        return (int) array_search($this, self::cases(), true);
    }
}
