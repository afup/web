<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members\SponsoringAnnuel;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MEMBRES_READER')]
final class ListAction extends SponsoringAnnuelController
{
    public function __invoke(int $entrepriseId): Response
    {
        $entreprise = $this->getEntreprise($entrepriseId);

        return $this->render('admin/members/company/sponsoring_annuel/list.html.twig', [
            'entreprise' => $entreprise,
            'sponsorings' => $this->sponsoringAnnuelRepository->findByEntreprise($entreprise),
        ]);
    }
}
