<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members\TagFormation;

use AppBundle\Association\Entity\Repository\TagFormationRepository;
use AppBundle\AuditLog\Audit;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Confirmation, avec le nombre d'entreprises concernées et celles qui n'auront plus aucun domaine, puis suppression :
 * la clé étrangère retire le tag de ces entreprises.
 */
#[IsGranted('ROLE_MEMBRES_WRITER')]
final class DeleteAction extends TagFormationController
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
        $nbEntreprises = $this->tagFormationRepository->countEntreprises($tag);

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('admin_tag_formation_delete', (string) $request->request->get('_token'))) {
                $this->addFlash('error', 'Token invalide');

                return $this->redirectToList();
            }

            $this->tagFormationRepository->delete($tag);
            $this->audit->log(sprintf('Suppression du domaine de formation « %s », retiré de %d entreprise(s)', $tag->libelle, $nbEntreprises));
            $this->addFlash('notice', 'Le domaine de formation a été supprimé');

            return $this->redirectToList();
        }

        return $this->render('admin/members/tag_formation/delete.html.twig', [
            'tag' => $tag,
            'nb_entreprises' => $nbEntreprises,
            'entreprises_sans_autre_domaine' => $this->tagFormationRepository->findEntreprisesSansAutreDomaine($tag),
        ]);
    }
}
