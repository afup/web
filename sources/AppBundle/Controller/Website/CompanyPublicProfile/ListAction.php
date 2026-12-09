<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\CompanyPublicProfile;

use AppBundle\Association\CompanyMembership\AnnuaireEntreprisesLoader;
use AppBundle\Association\CompanyMembership\FiltreAnnuaire;
use AppBundle\Twig\ViewRenderer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ListAction extends AbstractController
{
    public function __construct(
        private readonly ViewRenderer $view,
        private readonly AnnuaireEntreprisesLoader $annuaireEntreprisesLoader,
    ) {}

    public function __invoke(Request $request): Response
    {
        return $this->view->render('site/company_public_profile_list.html.twig', [
            'annuaire' => $this->annuaireEntreprisesLoader->load(FiltreAnnuaire::fromQuery($request->query)),
        ]);
    }
}
