<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members;

use AppBundle\Association\Entity\Repository\ClicFormationRepository;
use AppBundle\Association\Entity\Repository\CompanyMemberRepository;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Entreprises qui proposent des formations et clics vers leur page formations : chiffres réservés au back-office.
 */
#[IsGranted('ROLE_MEMBRES_READER')]
final class FormationsListAction extends AbstractController
{
    public function __construct(
        private readonly CompanyMemberRepository $companyMemberRepository,
        private readonly ClicFormationRepository $clicFormationRepository,
        private readonly ClockInterface $clock,
    ) {}

    public function __invoke(): Response
    {
        return $this->render('admin/members/formations/list.html.twig', [
            'entreprises' => $this->companyMemberRepository->findProposantDesFormations(),
            'clics_total' => $this->clicFormationRepository->countParEntreprise(),
            'clics_30_jours' => $this->clicFormationRepository->countParEntreprise($this->clock->now()->modify('-30 days')),
        ]);
    }
}
