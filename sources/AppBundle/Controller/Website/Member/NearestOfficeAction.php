<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\Member;

use AppBundle\Association\Form\NearestOfficeType;
use AppBundle\Association\Model\Repository\UserRepository;
use AppBundle\AuditLog\Audit;
use AppBundle\Security\Authentication;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

final class NearestOfficeAction extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly Authentication $authentication,
        private readonly Audit $audit,
    ) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $user = $this->authentication->getAfupUser();

        $form = $this->createForm(NearestOfficeType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->userRepository->save($user);

            $this->audit->log("Modification de l'antenne la plus proche de l'utilisateur " . $user->getUsername() . ' effectuée avec succès.');
            $this->addFlash('success', 'Votre antenne a été enregistrée !');
        } else {
            $this->addFlash('error', 'Veuillez choisir une antenne.');
        }

        return $this->redirectToRoute('member_index');
    }
}
