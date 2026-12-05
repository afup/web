<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members\SponsoringAnnuel;

use AppBundle\Association\Entity\Repository\CompanyMemberRepository;
use AppBundle\Association\Entity\Repository\SponsoringAnnuelRepository;
use AppBundle\Association\Form\SponsoringAnnuelData;
use AppBundle\Association\Form\SponsoringAnnuelType;
use AppBundle\AuditLog\Audit;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MEMBRES_WRITER')]
final class AddAction extends SponsoringAnnuelController
{
    public function __construct(
        CompanyMemberRepository $companyMemberRepository,
        SponsoringAnnuelRepository $sponsoringAnnuelRepository,
        private readonly ClockInterface $clock,
        private readonly Audit $audit,
    ) {
        parent::__construct($companyMemberRepository, $sponsoringAnnuelRepository);
    }

    public function __invoke(int $entrepriseId, Request $request): Response
    {
        $entreprise = $this->getEntreprise($entrepriseId);

        // Un sponsoring est annuel : par défaut, un an à partir d'aujourd'hui.
        $data = new SponsoringAnnuelData();
        $data->dateDebut = $this->clock->now()->setTime(0, 0);
        $data->dateFin = $data->dateDebut->modify('+1 year -1 day');

        $form = $this->createForm(SponsoringAnnuelType::class, $data);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $sponsoring = $data->toSponsoring($entreprise);
            $this->sponsoringAnnuelRepository->save($sponsoring);
            $this->audit->log('Ajout du parrainage : ' . $this->describe($sponsoring));
            $this->addFlash('notice', 'Le parrainage a été ajouté');

            return $this->redirectToList($entreprise);
        }

        return $this->render('admin/members/company/sponsoring_annuel/form.html.twig', [
            'entreprise' => $entreprise,
            'form' => $form->createView(),
            'title' => 'Ajouter un parrainage',
            'submitLabel' => 'Ajouter',
        ]);
    }
}
