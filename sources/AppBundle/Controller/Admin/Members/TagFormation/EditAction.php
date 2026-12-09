<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members\TagFormation;

use AppBundle\Association\Entity\Repository\TagFormationRepository;
use AppBundle\Association\Form\TagFormationData;
use AppBundle\AuditLog\Audit;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MEMBRES_WRITER')]
final class EditAction extends TagFormationController
{
    public function __construct(
        TagFormationRepository $tagFormationRepository,
        private readonly Audit $audit,
    ) {
        parent::__construct($tagFormationRepository);
    }

    public function __invoke(int $id, Request $request): Response
    {
        $tag = $this->getTag($id);
        $data = new TagFormationData();
        $data->libelle = $tag->libelle;
        $form = $this->createLibelleForm($data, 'Renommer');
        $libelle = $this->handleLibelle($form, $data, $request, $tag);
        if ($libelle !== null) {
            $ancienLibelle = $tag->libelle;
            $tag->libelle = $libelle;
            $this->tagFormationRepository->save($tag);
            $this->audit->log(sprintf('Renommage du domaine de formation « %s » en « %s »', $ancienLibelle, $libelle));
            $this->addFlash('notice', 'Le domaine de formation a été renommé');

            return $this->redirectToList();
        }

        return $this->render('admin/members/tag_formation/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Renommer le domaine de formation « ' . $tag->libelle . ' »',
        ]);
    }
}
