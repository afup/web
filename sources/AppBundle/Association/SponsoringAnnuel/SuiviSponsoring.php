<?php

declare(strict_types=1);

namespace AppBundle\Association\SponsoringAnnuel;

use AppBundle\Association\Entity\SponsoringAnnuel;

/**
 * Sponsorings d'une entreprise vus depuis un jour donné : en cours, à venir et passés.
 */
final readonly class SuiviSponsoring
{
    /**
     * Nombre de mois avant la fin d'un sponsoring à partir duquel on invite à le renouveler.
     */
    private const int MOIS_AVANT_RENOUVELLEMENT = 1;

    /**
     * @param list<SponsoringAnnuel> $enCours
     * @param list<SponsoringAnnuel> $aVenir
     * @param list<SponsoringAnnuel> $passes
     */
    private function __construct(
        public \DateTimeImmutable $aujourdhui,
        public array $enCours,
        public array $aVenir,
        public array $passes,
    ) {}

    /**
     * @param list<SponsoringAnnuel> $sponsorings du plus récent au plus ancien
     */
    public static function fromSponsorings(array $sponsorings, \DateTimeImmutable $aujourdhui): self
    {
        $aujourdhui = $aujourdhui->setTime(0, 0);
        $enCours = $aVenir = $passes = [];
        foreach ($sponsorings as $sponsoring) {
            if ($sponsoring->dateDebut > $aujourdhui) {
                $aVenir[] = $sponsoring;
            } elseif ($sponsoring->dateFin < $aujourdhui) {
                $passes[] = $sponsoring;
            } else {
                $enCours[] = $sponsoring;
            }
        }

        return new self($aujourdhui, $enCours, array_reverse($aVenir), $passes);
    }

    public function isVide(): bool
    {
        return $this->enCours === [] && $this->aVenir === [] && $this->passes === [];
    }

    /**
     * Jours restants, le jour même et le dernier jour compris.
     */
    public function getJoursRestants(SponsoringAnnuel $sponsoring): int
    {
        return (int) $this->aujourdhui->diff($sponsoring->dateFin->setTime(0, 0))->days + 1;
    }

    /**
     * Le sponsoring finit bientôt et aucun sponsoring n'est prévu après lui.
     */
    public function isRenouvellementAPrevoir(SponsoringAnnuel $sponsoring): bool
    {
        if ($this->aVenir !== []) {
            return false;
        }

        return $sponsoring->dateFin <= $this->aujourdhui->modify(sprintf('+%d month', self::MOIS_AVANT_RENOUVELLEMENT));
    }
}
