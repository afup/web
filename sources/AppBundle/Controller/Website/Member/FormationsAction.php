<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\Member;

use AppBundle\Association\Entity\Repository\CompanyMemberRepository;
use AppBundle\Association\Form\FormationsEntrepriseData;
use AppBundle\Association\Form\FormationsEntrepriseType;
use AppBundle\Security\Authentication;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_COMPANY_MANAGER')]
final class FormationsAction extends AbstractController
{
    public function __construct(
        private readonly CompanyMemberRepository $companyMemberRepository,
        private readonly Authentication $authentication,
    ) {}

    public function __invoke(Request $request): Response
    {
        $entreprise = $this->companyMemberRepository->findWithLastSubscription($this->authentication->getAfupUser()->getCompanyId())
            ?? throw $this->createNotFoundException('Company member not found');

        $data = FormationsEntrepriseData::fromEntreprise($entreprise);
        $form = $this->createForm(FormationsEntrepriseType::class, $data);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $data->applyTo($entreprise);
            $this->companyMemberRepository->save($entreprise);
            $this->addFlash('success', 'Modifications enregistrées');

            return $this->redirectToRoute('member_company_formations');
        }

        return $this->render('site/member/company_formations.html.twig', [
            'form' => $form->createView(),
            'entreprise' => $entreprise,
            'public_profile_displayable' => $entreprise->isPublicProfileDisplayable(),
        ]);
    }
}
