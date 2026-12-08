<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members\SponsoringAnnuel;

use AppBundle\Association\Entity\Repository\CompanyMemberRepository;
use AppBundle\Association\Entity\Repository\SponsoringAnnuelRepository;
use AppBundle\AuditLog\Audit;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MEMBRES_WRITER')]
final class DeleteAction extends SponsoringAnnuelController
{
    public function __construct(
        CompanyMemberRepository $companyMemberRepository,
        SponsoringAnnuelRepository $sponsoringAnnuelRepository,
        private readonly Audit $audit,
    ) {
        parent::__construct($companyMemberRepository, $sponsoringAnnuelRepository);
    }

    public function __invoke(int $entrepriseId, int $sponsoringId, string $token): Response
    {
        $entreprise = $this->getEntreprise($entrepriseId);
        if (!$this->isCsrfTokenValid('admin_sponsoring_annuel_delete', $token)) {
            $this->addFlash('error', 'Token invalide');

            return $this->redirectToList($entreprise);
        }

        $sponsoring = $this->getSponsoring($entreprise, $sponsoringId);
        $description = $this->describe($sponsoring);
        $this->sponsoringAnnuelRepository->delete($sponsoring);
        $this->audit->log('Suppression du sponsoring ' . $sponsoringId . ' : ' . $description);
        $this->addFlash('notice', 'Le sponsoring a été supprimé');

        return $this->redirectToList($entreprise);
    }
}
