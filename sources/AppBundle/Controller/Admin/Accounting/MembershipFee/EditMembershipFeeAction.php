<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Accounting\MembershipFee;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\MemberType;
use AppBundle\Association\Entity\Repository\CompanyMemberRepository;
use AppBundle\Association\Model\Repository\UserRepository;
use AppBundle\AuditLog\Audit;
use AppBundle\MembershipFee\Entity\Repository\CotisationRepository;
use AppBundle\MembershipFee\Form\MembershipFeeType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_COMPTA_WRITER')]
class EditMembershipFeeAction extends AbstractController
{
    public function __construct(
        private readonly CompanyMemberRepository $companyMemberRepository,
        private readonly UserRepository $userRepository,
        private readonly CotisationRepository $membershipFeeRepository,
        private readonly Audit $audit,
    ) {}

    public function __invoke(MemberType $memberType, int $memberId, int $membershipFeeId, Request $request): Response
    {
        $membershipFee = $this->membershipFeeRepository->find($membershipFeeId);
        $member = match ($memberType) {
            MemberType::MemberCompany => $this->companyMemberRepository->find($memberId),
            MemberType::MemberPhysical => $this->userRepository->get($memberId),
        };

        if ($member === null) {
            throw $this->createNotFoundException('Membre non trouvé');
        }

        $form = $this->createForm(MembershipFeeType::class, $membershipFee);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $name = $member instanceof CompanyMember ? $member->companyName : ($member->getFirstName() . ' ' . $member->getLastName());
            // Les logs désignent le membre par son identifiant : son nom n'aurait pas à y rester
            $membre = ($memberType === MemberType::MemberCompany ? 'la personne morale ' : 'la personne physique ') . $memberId;

            try {
                $this->membershipFeeRepository->save($membershipFee);
                $this->audit->log('Modification de la cotisation ' . $membershipFeeId . ' pour ' . $membre);
                $this->addFlash('notice', 'La cotisation pour ' . $name . ' a bien été modifiée');
            } catch (\Exception) {
                $this->addFlash('error', 'Une erreur est survenue lors de la modification de la cotisation (' . $membershipFeeId . ') pour ' . $name);
            }

            return $this->redirectToRoute('admin_membership_fee_list', ['memberType' => $memberType->value, 'memberId' => $memberId]);
        }

        return $this->render('admin/accounting/membership/edit.html.twig', [
            'memberType' => $memberType,
            'memberId' => $memberId,
            'member' => $member,
            'form' => $form->createView(),
            'submitLabel' => 'Modifier',
        ]);
    }
}
