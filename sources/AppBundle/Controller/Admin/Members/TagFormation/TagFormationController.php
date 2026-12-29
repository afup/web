<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members\TagFormation;

use AppBundle\Association\Entity\Repository\TagFormationRepository;
use AppBundle\Association\Entity\TagFormation;
use AppBundle\Association\Form\TagFormationData;
use AppBundle\Association\Form\TagFormationType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

abstract class TagFormationController extends AbstractController
{
    public function __construct(protected readonly TagFormationRepository $tagFormationRepository) {}

    protected function getTag(int $id): TagFormation
    {
        return $this->tagFormationRepository->find($id)
            ?? throw $this->createNotFoundException('Domaine de formation non trouvé');
    }

    /**
     * @return FormInterface<TagFormationData>
     */
    protected function createLibelleForm(TagFormationData $data, string $submitLabel): FormInterface
    {
        return $this->createForm(TagFormationType::class, $data, ['submit_label' => $submitLabel]);
    }

    /**
     * Libellé saisi et validé, unique parmi les tags ; null tant que le formulaire n'est pas soumis et valide.
     *
     * @param FormInterface<TagFormationData> $form
     */
    protected function handleLibelle(FormInterface $form, TagFormationData $data, Request $request, ?TagFormation $tagRenomme = null): ?string
    {
        $form->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            return null;
        }

        $libelle = trim((string) $data->libelle);
        if ($this->tagFormationRepository->existeDeja($libelle, $tagRenomme)) {
            $form->get('libelle')->addError(new FormError('Ce domaine de formation existe déjà.'));

            return null;
        }

        return $libelle;
    }

    protected function redirectToList(): Response
    {
        return $this->redirectToRoute('admin_members_tag_formation_list');
    }
}
