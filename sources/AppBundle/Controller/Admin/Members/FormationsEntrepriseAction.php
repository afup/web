<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members;

use AppBundle\Association\Entity\Repository\ClicFormationRepository;
use AppBundle\Association\Entity\Repository\CompanyMemberRepository;
use AppBundle\Association\Entity\TagFormation;
use AppBundle\Association\Form\FormationsEntrepriseData;
use AppBundle\Association\Form\FormationsEntrepriseType;
use AppBundle\AuditLog\Audit;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Formations d'une entreprise : sa configuration, que l'admin peut corriger, et les clics sur le lien vers sa page formations.
 */
#[IsGranted('ROLE_MEMBRES_READER')]
final class FormationsEntrepriseAction extends AbstractController
{
    public function __construct(
        private readonly CompanyMemberRepository $companyMemberRepository,
        private readonly ClicFormationRepository $clicFormationRepository,
        private readonly Audit $audit,
    ) {}

    public function __invoke(int $entrepriseId, Request $request): Response
    {
        $entreprise = $this->companyMemberRepository->find($entrepriseId)
            ?? throw $this->createNotFoundException('Personne morale non trouvée');

        $data = FormationsEntrepriseData::fromEntreprise($entreprise);
        $form = $this->createForm(FormationsEntrepriseType::class, $data);
        $form->handleRequest($request);
        if ($form->isSubmitted()) {
            $this->denyAccessUnlessGranted('ROLE_MEMBRES_WRITER');
        }
        if ($form->isSubmitted() && $form->isValid()) {
            $data->applyTo($entreprise);
            $this->companyMemberRepository->save($entreprise);
            $this->audit->log(sprintf(
                'Modification des formations de %s : %s (%s)',
                $entreprise->companyName,
                $entreprise->formationsUrl ?? 'aucune URL',
                implode(', ', array_map(static fn(TagFormation $tag): string => $tag->libelle, $entreprise->getTagsFormation())),
            ));
            $this->addFlash('notice', 'Les formations ont été enregistrées');

            return $this->redirectToRoute('admin_members_company_formations', ['entrepriseId' => $entreprise->id]);
        }

        $clicsParMois = $this->clicFormationRepository->countParMois($entreprise);

        return $this->render('admin/members/company/formations.html.twig', [
            'entreprise' => $entreprise,
            'form' => $form->createView(),
            'clics_par_mois' => $clicsParMois,
            'clics_total' => array_sum($clicsParMois),
        ]);
    }
}
