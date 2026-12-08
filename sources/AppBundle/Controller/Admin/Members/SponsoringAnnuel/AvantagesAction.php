<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members\SponsoringAnnuel;

use AppBundle\Association\Entity\Repository\CompanyMemberRepository;
use AppBundle\Association\Entity\Repository\SponsoringAnnuelRepository;
use AppBundle\Association\Form\AvantagesUtilisesType;
use AppBundle\AuditLog\Audit;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Un lecteur du module Membres voit les avantages sans pouvoir les modifier.
 */
#[IsGranted('ROLE_MEMBRES_READER')]
final class AvantagesAction extends SponsoringAnnuelController
{
    public function __construct(
        CompanyMemberRepository $companyMemberRepository,
        SponsoringAnnuelRepository $sponsoringAnnuelRepository,
        private readonly Audit $audit,
    ) {
        parent::__construct($companyMemberRepository, $sponsoringAnnuelRepository);
    }

    public function __invoke(int $entrepriseId, int $sponsoringId, Request $request): Response
    {
        $entreprise = $this->getEntreprise($entrepriseId);
        $sponsoring = $this->getSponsoring($entreprise, $sponsoringId);

        $data = [];
        foreach ($sponsoring->getAvantagesASaisir() as $avantage) {
            $data[$avantage->code] = $avantage->quantifiable ? $avantage->getQuantiteUtilisee() : $avantage->isRealise();
        }

        $peutModifier = $this->isGranted('ROLE_MEMBRES_WRITER');
        if ($request->isMethod('POST') && !$peutModifier) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(AvantagesUtilisesType::class, $data, [
            'sponsoring' => $sponsoring,
            'disabled' => !$peutModifier,
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            foreach ($sponsoring->getAvantagesASaisir() as $avantage) {
                $utilise = $form->get($avantage->code)->getData();
                \assert(\is_int($utilise) || \is_bool($utilise));
                $avantage->enregistrerUtilisation((int) $utilise);
            }
            $this->sponsoringAnnuelRepository->save($sponsoring);
            $this->audit->log('Utilisation des avantages du sponsoring ' . $sponsoring->id . ' : ' . $this->describe($sponsoring));
            $this->addFlash('notice', 'Les avantages utilisés ont été enregistrés');

            return $this->redirectToList($entreprise);
        }

        return $this->render('admin/members/company/sponsoring_annuel/avantages.html.twig', [
            'entreprise' => $entreprise,
            'sponsoring' => $sponsoring,
            'form' => $form->createView(),
            'peut_modifier' => $peutModifier,
        ]);
    }
}
