<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members\SponsoringAnnuel;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\SponsoringAnnuel;
use AppBundle\Association\Entity\Repository\CompanyMemberRepository;
use AppBundle\Association\Entity\Repository\SponsoringAnnuelRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

abstract class SponsoringAnnuelController extends AbstractController
{
    public function __construct(
        protected readonly CompanyMemberRepository $companyMemberRepository,
        protected readonly SponsoringAnnuelRepository $sponsoringAnnuelRepository,
    ) {}

    protected function getEntreprise(int $entrepriseId): CompanyMember
    {
        return $this->companyMemberRepository->find($entrepriseId)
            ?? throw $this->createNotFoundException('Personne morale non trouvée');
    }

    /**
     * Le sponsoring doit appartenir à l'entreprise de l'URL.
     */
    protected function getSponsoring(CompanyMember $entreprise, int $sponsoringId): SponsoringAnnuel
    {
        $sponsoring = $this->sponsoringAnnuelRepository->find($sponsoringId);
        if ($sponsoring === null || $sponsoring->entreprise->id !== $entreprise->id) {
            throw $this->createNotFoundException('Parrainage non trouvé');
        }

        return $sponsoring;
    }

    protected function redirectToList(CompanyMember $entreprise): Response
    {
        return $this->redirectToRoute('admin_members_sponsoring_annuel_list', ['entrepriseId' => $entreprise->id]);
    }

    protected function describe(SponsoringAnnuel $sponsoring): string
    {
        return sprintf(
            'Sponsor %s de %s du %s au %s',
            $sponsoring->getNiveau()->label(),
            $sponsoring->entreprise->companyName,
            $sponsoring->dateDebut->format('d/m/Y'),
            $sponsoring->dateFin->format('d/m/Y'),
        );
    }
}
