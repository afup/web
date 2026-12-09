<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members\TagFormation;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MEMBRES_READER')]
final class ListAction extends TagFormationController
{
    public function __invoke(): Response
    {
        return $this->render('admin/members/tag_formation/list.html.twig', [
            'tags' => $this->tagFormationRepository->findAllOrdered(),
            'nb_entreprises' => $this->tagFormationRepository->countEntreprisesParTag(),
        ]);
    }
}
