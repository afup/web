<?php

declare(strict_types=1);

namespace AppBundle\Association\CompanyMembership;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\Repository\CompanyMemberRepository;
use AppBundle\Association\Entity\Repository\SponsoringAnnuelRepository;
use AppBundle\Association\Enum\NiveauSponsoring;
use AppBundle\Association\SponsoringAnnuel\NiveauxSponsoringEnCours;
use Psr\Clock\ClockInterface;

final readonly class AnnuaireEntreprisesLoader
{
    public function __construct(
        private CompanyMemberRepository $companyMemberRepository,
        private SponsoringAnnuelRepository $sponsoringAnnuelRepository,
        private ClockInterface $clock,
    ) {}

    public function load(FiltreAnnuaire $filtre = new FiltreAnnuaire()): AnnuaireEntreprises
    {
        $aujourdhui = $this->clock->now();

        return AnnuaireEntreprises::organiser(
            $this->companyMemberRepository->findDisplayableCompanies(),
            NiveauxSponsoringEnCours::fromSponsorings($this->sponsoringAnnuelRepository->findEnCours($aujourdhui)),
            $aujourdhui,
            $filtre,
        );
    }

    /**
     * Au moins une entreprise de l'annuaire propose des formations. Sinon, le filtre de l'annuaire est masqué
     * (voir AnnuaireEntreprises::$formationsDisponibles) : un lien vers l'annuaire filtré afficherait tout l'annuaire.
     */
    public function formationsDisponibles(): bool
    {
        return array_any(
            $this->companyMemberRepository->findDisplayableCompanies(),
            static fn(CompanyMember $entreprise): bool => $entreprise->proposeDesFormations(),
        );
    }

    public function getNiveauSponsoringEnCours(CompanyMember $entreprise): ?NiveauSponsoring
    {
        return NiveauxSponsoringEnCours::fromSponsorings(
            $this->sponsoringAnnuelRepository->findEnCours($this->clock->now(), $entreprise),
        )->getNiveau($entreprise);
    }
}
