<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members;

use AppBundle\Association\Event\UserDeletedEvent;
use AppBundle\Association\Model\Repository\UserRepository;
use AppBundle\AuditLog\Audit;
use AppBundle\Security\ManageUserVoter;
use Exception;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MEMBRES_WRITER')]
class UserDeleteAction extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly Audit $audit,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $user = $this->userRepository->get($request->query->get('id'));
        if (null === $user) {
            throw $this->createNotFoundException('Utilisateur non trouvé');
        }
        $this->denyAccessUnlessGranted(ManageUserVoter::MANAGE_USER, $user);

        try {
            // Doctrine vide l'id de l'entité supprimée : on le lit avant.
            $userId = $user->getId();
            $this->userRepository->remove($user);
            $this->eventDispatcher->dispatch(new UserDeletedEvent($userId));
            $this->audit->log('Suppression de la personne physique ' . $userId);
            $this->addFlash('notice', 'La personne physique a été supprimée');
        } catch (InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());
        } catch (Exception) {
            $this->addFlash('error', 'Une erreur est survenue lors de la suppression de la personne physique');
        }

        return $this->redirectToRoute('admin_members_user_list');
    }
}
