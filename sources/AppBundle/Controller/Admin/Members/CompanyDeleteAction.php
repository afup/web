<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members;

use AppBundle\Association\Entity\Repository\CompanyMemberRepository;
use AppBundle\Association\Event\CompanyDeletedEvent;
use AppBundle\AuditLog\Audit;
use Exception;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MEMBRES_WRITER')]
class CompanyDeleteAction extends AbstractController
{
    public function __construct(
        private readonly CompanyMemberRepository $companyMemberRepository,
        private readonly Audit $audit,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $companyMember = $this->companyMemberRepository->find($request->query->getInt('id'));
        if (null === $companyMember) {
            throw $this->createNotFoundException('Personne morale non trouvée');
        }
        try {
            // Doctrine vide l'id de l'entité supprimée : on le lit avant.
            $companyId = $companyMember->id;
            $this->companyMemberRepository->remove($companyMember);
            $this->eventDispatcher->dispatch(new CompanyDeletedEvent($companyId));
            $this->audit->log('Suppression de la personne morale ' . $companyId);
            $this->addFlash('notice', 'La personne morale a été supprimée');
        } catch (InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());
        } catch (Exception) {
            $this->addFlash('error', 'Une erreur est survenue lors de la suppression de la personne morale');
        }

        return $this->redirectToRoute('admin_members_company_list');
    }
}
