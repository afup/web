<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\CompanyPublicProfile;

use AppBundle\Association\CompanyMembership\AnnuaireEntreprisesLoader;
use AppBundle\Association\CompanyMembership\FiltreAnnuaire;
use AppBundle\Twig\ViewRenderer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;

final class ListAction extends AbstractController
{
    public function __construct(
        private readonly ViewRenderer $view,
        private readonly AnnuaireEntreprisesLoader $annuaireEntreprisesLoader,
    ) {}

    /**
     * Une valeur invalide dans l'URL est ignorée (FILTER_NULL_ON_FAILURE) plutôt que de renvoyer une 404.
     */
    public function __invoke(
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?bool $formations = null,
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?string $domaine = null,
    ): Response {
        return $this->view->render('site/company_public_profile_list.html.twig', [
            'annuaire' => $this->annuaireEntreprisesLoader->load(FiltreAnnuaire::fromQueryParameters($formations, $domaine)),
        ]);
    }
}
