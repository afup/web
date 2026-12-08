<?php

declare(strict_types=1);

namespace AppBundle\Association\SponsoringAnnuel;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\SponsoringAnnuel;
use AppBundle\Association\Enum\NiveauSponsoring;

/**
 * Niveau de sponsor de chaque entreprise à une date donnée.
 */
final readonly class NiveauxSponsoringEnCours
{
    /**
     * @param array<int, NiveauSponsoring> $niveauxParEntreprise
     */
    private function __construct(private array $niveauxParEntreprise) {}

    /**
     * Deux périodes en cours qui se chevauchent (un renouvellement anticipé à un autre niveau) : le plus haut l'emporte.
     *
     * @param list<SponsoringAnnuel> $sponsoringsEnCours
     */
    public static function fromSponsorings(array $sponsoringsEnCours): self
    {
        $niveaux = [];
        foreach ($sponsoringsEnCours as $sponsoring) {
            $entrepriseId = $sponsoring->entreprise->id;
            $connu = $niveaux[$entrepriseId] ?? null;
            if ($connu === null || $sponsoring->getNiveau()->getRang() < $connu->getRang()) {
                $niveaux[$entrepriseId] = $sponsoring->getNiveau();
            }
        }

        return new self($niveaux);
    }

    public function getNiveau(CompanyMember $entreprise): ?NiveauSponsoring
    {
        return $this->niveauxParEntreprise[$entreprise->id] ?? null;
    }
}
