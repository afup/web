<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\Member;

use AppBundle\Association\Entity\Repository\CompanyMemberRepository;
use AppBundle\Association\Entity\Repository\SponsoringAnnuelRepository;
use AppBundle\Association\SponsoringAnnuel\SuiviSponsoring;
use AppBundle\Security\Authentication;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_COMPANY_MANAGER')]
final class SponsoringAnnuelAction extends AbstractController
{
    public function __construct(
        private readonly CompanyMemberRepository $companyMemberRepository,
        private readonly SponsoringAnnuelRepository $sponsoringAnnuelRepository,
        private readonly Authentication $authentication,
        private readonly ClockInterface $clock,
    ) {}

    public function __invoke(): Response
    {
        $entreprise = $this->companyMemberRepository->findWithLastSubscription($this->authentication->getAfupUser()->getCompanyId())
            ?? throw $this->createNotFoundException('Company member not found');

        return $this->render('site/member/sponsoring_annuel.html.twig', [
            'entreprise' => $entreprise,
            'suivi' => SuiviSponsoring::fromSponsorings(
                $this->sponsoringAnnuelRepository->findByEntreprise($entreprise),
                $this->clock->now(),
            ),
        ]);
    }
}
