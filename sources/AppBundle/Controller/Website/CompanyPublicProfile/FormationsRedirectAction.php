<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\CompanyPublicProfile;

use AppBundle\Association\CompanyMembership\DetecteurRobot;
use AppBundle\Association\Entity\Repository\ClicFormationRepository;
use AppBundle\Association\Entity\Repository\CompanyMemberRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Lien vers la page formations d'une entreprise : compte le clic, sauf celui d'un robot, puis redirige.
 */
final class FormationsRedirectAction extends CompanyPublicProfileController
{
    public function __construct(
        CompanyMemberRepository $companyMemberRepository,
        private readonly ClicFormationRepository $clicFormationRepository,
        private readonly ClockInterface $clock,
        private readonly DetecteurRobot $detecteurRobot,
    ) {
        parent::__construct($companyMemberRepository);
    }

    public function __invoke(int $id, string $slug, Request $request): RedirectResponse
    {
        $companyMember = $this->checkAndGetCompanyMember($id, $slug);
        if (!$companyMember->proposeDesFormations()) {
            throw $this->createNotFoundException('Formations not found');
        }

        // La route n'accepte que GET, mais le routeur y laisse aussi passer HEAD : seul un GET est un clic.
        if ($request->isMethod('GET') && !$this->detecteurRobot->isRobot($request->headers->get('User-Agent'))) {
            $this->clicFormationRepository->enregistrer($companyMember, $this->clock->now());
        }

        $response = new RedirectResponse((string) $companyMember->formationsUrl);
        // Ni indexée, ni mise en cache : chaque clic passe par ici.
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
