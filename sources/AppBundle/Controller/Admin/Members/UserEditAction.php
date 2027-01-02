<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members;

use AppBundle\Association\Form\UserBadgeType;
use AppBundle\Association\Event\UserUpdatedEvent;
use AppBundle\Association\Form\UserEditType;
use AppBundle\Association\Model\Repository\UserRepository;
use AppBundle\AuditLog\Audit;
use AppBundle\Security\ManageUserVoter;
use AppBundle\Event\Entity\Repository\UserBadgeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MEMBRES_WRITER')]
class UserEditAction extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserBadgeRepository $userBadgeRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly Audit $audit,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {}

    public function __invoke(Request $request): Response
    {
        $user = $this->userRepository->get($request->query->get('id'));
        if (!$user) {
            $this->addFlash('error', 'Utilisateur non trouvé');
            return $this->redirectToRoute('admin_members_user_list');
        }
        $this->denyAccessUnlessGranted(ManageUserVoter::MANAGE_USER, $user);

        $form = $this->createForm(UserEditType::class, $user, [
            'can_grant_super_admin' => $this->isGranted('ROLE_SUPER_ADMIN'),
            // Changer le mot de passe d'un tiers permet de prendre son compte : réservé au super admin
            'can_edit_password' => $this->isGranted('ROLE_SUPER_ADMIN'),
            // Attribuer des droits sur les modules revient à étendre ses propres accès : réservé au super admin
            'can_edit_modules' => $this->isGranted('ROLE_SUPER_ADMIN'),
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            // Save password if not empty
            $newPassword = $form->has('plainPassword') ? $form->get('plainPassword')->getViewData()['first'] : null;
            if ($newPassword) {
                $user->setPassword($this->passwordHasher->hashPassword($user, $newPassword));
            }

            $this->userRepository->edit($user);
            $this->eventDispatcher->dispatch(new UserUpdatedEvent($user));
            $this->audit->log('Modification de la personne physique ' . $user->getFirstName() . ' ' . $user->getLastName() . ' (' . $user->getId() . ')');
            // Redirection sur la liste filtrée
            $this->addFlash('notice', 'La personne physique a été modifiée');

            return $this->redirectToRoute('admin_members_user_list', [
                'filter' => $user->getEmail(),
            ]);
        }

        $userBadges = $this->userBadgeRepository->findByUserId((int) $user->getId());
        $userBadgeForm = $this->createForm(UserBadgeType::class, [], [
            'user' => $user,
            'action' => $this->generateUrl('admin_members_user_badge_new', [
                'user_id' => $user->getId(),
            ]),
        ]);

        return $this->render('admin/members/user_edit.html.twig', [
            'user' => $user,
            'user_badges' => $userBadges,
            'user_badge_form' => $userBadgeForm->createView(),
            'form' => $form->createView(),
        ]);
    }
}
