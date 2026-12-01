<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members\SponsoringAnnuel;

use AppBundle\Association\Entity\Repository\CompanyMemberRepository;
use AppBundle\Association\Entity\Repository\SponsoringAnnuelRepository;
use AppBundle\Association\Form\SponsoringAnnuelData;
use AppBundle\Association\Form\SponsoringAnnuelType;
use AppBundle\AuditLog\Audit;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MEMBRES_WRITER')]
final class EditAction extends SponsoringAnnuelController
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

        $data = SponsoringAnnuelData::fromSponsoring($sponsoring);
        $form = $this->createForm(SponsoringAnnuelType::class, $data);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $data->applyTo($sponsoring);
            $this->sponsoringAnnuelRepository->save($sponsoring);
            $this->audit->log('Modification du parrainage ' . $sponsoring->id . ' : ' . $this->describe($sponsoring));
            $this->addFlash('notice', 'Le parrainage a été modifié');

            return $this->redirectToList($entreprise);
        }

        return $this->render('admin/members/company/sponsoring_annuel/form.html.twig', [
            'entreprise' => $entreprise,
            'form' => $form->createView(),
            'title' => 'Modifier un parrainage',
            'submitLabel' => 'Modifier',
        ]);
    }
}
