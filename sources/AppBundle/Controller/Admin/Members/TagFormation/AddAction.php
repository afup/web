<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members\TagFormation;

use AppBundle\Association\Entity\Repository\TagFormationRepository;
use AppBundle\Association\Entity\TagFormation;
use AppBundle\Association\Form\TagFormationData;
use AppBundle\AuditLog\Audit;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MEMBRES_WRITER')]
final class AddAction extends TagFormationController
{
    public function __construct(
        TagFormationRepository $tagFormationRepository,
        private readonly Audit $audit,
    ) {
        parent::__construct($tagFormationRepository);
    }

    public function __invoke(Request $request): Response
    {
        $data = new TagFormationData();
        $form = $this->createLibelleForm($data, 'Ajouter');
        $libelle = $this->handleLibelle($form, $data, $request);
        if ($libelle !== null) {
            $this->tagFormationRepository->save(new TagFormation($libelle));
            $this->audit->log('Ajout du domaine de formation : ' . $libelle);
            $this->addFlash('notice', 'Le domaine de formation a été ajouté');

            return $this->redirectToList();
        }

        return $this->render('admin/members/tag_formation/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Ajouter un domaine de formation',
        ]);
    }
}
