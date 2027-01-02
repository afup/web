<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Rgpd;

use AppBundle\Rgpd\Entity\Repository\EffacementRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
final class EffacementListAction extends AbstractController
{
    public function __construct(private readonly EffacementRepository $effacementRepository) {}

    public function __invoke(): Response
    {
        return $this->render('admin/rgpd/effacements.html.twig', [
            'lignes' => $this->effacementRepository->listerAvecAdministrateur(),
        ]);
    }
}
