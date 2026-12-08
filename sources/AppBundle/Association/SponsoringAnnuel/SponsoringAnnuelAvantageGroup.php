<?php

declare(strict_types=1);

namespace AppBundle\Association\SponsoringAnnuel;

use AppBundle\Association\Entity\SponsoringAnnuelAvantage;

/**
 * Avantages d'un sponsoring qui appartiennent à une même rubrique de la grille.
 */
final readonly class SponsoringAnnuelAvantageGroup
{
    /**
     * @param non-empty-list<SponsoringAnnuelAvantage> $avantages
     */
    public function __construct(
        public string $rubrique,
        public array $avantages,
    ) {}

    /**
     * Regroupe en gardant l'ordre : la grille liste les avantages rubrique par rubrique.
     *
     * @param list<SponsoringAnnuelAvantage> $avantages
     *
     * @return list<self>
     */
    public static function fromAvantages(array $avantages): array
    {
        $parRubrique = [];
        foreach ($avantages as $avantage) {
            $parRubrique[$avantage->rubrique][] = $avantage;
        }

        $groups = [];
        foreach ($parRubrique as $rubrique => $avantagesRubrique) {
            $groups[] = new self($rubrique, $avantagesRubrique);
        }

        return $groups;
    }
}
