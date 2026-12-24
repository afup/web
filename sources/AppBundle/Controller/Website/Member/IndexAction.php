<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\Member;

use AppBundle\Antennes\Entity\Repository\AntenneRepository;
use AppBundle\AssembleeGenerale\Entity\Repository\AssembleeGeneraleRepository;
use AppBundle\AssembleeGenerale\Entity\Repository\QuestionRepository;
use AppBundle\Association\CompanyMembership\AnnuaireEntreprisesLoader;
use AppBundle\Association\Form\NearestOfficeType;
use AppBundle\Association\Entity\Repository\CompanyMemberRepository;
use AppBundle\Association\Entity\Repository\SponsoringAnnuelRepository;
use AppBundle\Association\UserMembership\BadgesComputer;
use AppBundle\Association\UserMembership\UserService;
use AppBundle\AssembleeGenerale\Entity\Repository\PresenceRepository;
use AppBundle\MembershipFee\Entity\Cotisation;
use AppBundle\Security\Authentication;
use AppBundle\Veille\Entity\Repository\NewsletterInscriptionRepository;
use AppBundle\Twig\ViewRenderer;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

final class IndexAction extends AbstractController
{
    public const int DAYS_BEFORE_CALL_TO_UPDATE = 15;

    public function __construct(
        private readonly ViewRenderer $view,
        private readonly AssembleeGeneraleRepository $assembleGeneraleRepository,
        private readonly PresenceRepository $presenceRepository,
        private readonly UserService $userService,
        private readonly QuestionRepository $questionRepository,
        private readonly BadgesComputer $badgesComputer,
        private readonly NewsletterInscriptionRepository $newsletterInscriptionRepository,
        private readonly Authentication $authentication,
        private readonly AntenneRepository $antenneRepository,
        private readonly CompanyMemberRepository $companyMemberRepository,
        private readonly SponsoringAnnuelRepository $sponsoringAnnuelRepository,
        private readonly ClockInterface $clock,
        private readonly AnnuaireEntreprisesLoader $annuaireEntreprisesLoader,
    ) {}

    public function __invoke(): Response
    {
        $user = $this->authentication->getAfupUser();
        $userService = $this->userService;
        $cotisation = $userService->getLastSubscription($user);

        $dateFinCotisation = null;
        if ($cotisation instanceof Cotisation) {
            $dateFinCotisation = $cotisation->dateFin;
        }

        $daysBeforeMembershipExpiration = $user->getDaysBeforeMembershipExpiration();

        $latestDate = $this->assembleGeneraleRepository->getLatestDate();
        $hasGeneralMeetingPlanned = $this->assembleGeneraleRepository->hasPlanned();

        $displayLinkToGeneralMeetingVote = false;

        if ($hasGeneralMeetingPlanned
            && null !== $latestDate
            && ($latestDate->format('Y-m-d') === new \DateTime('-1 day')->format('Y-m-d'))
            && count($this->questionRepository->loadByDate($latestDate)) > 0
        ) {
            $displayLinkToGeneralMeetingVote = true;
        }

        $nearestOfficeForm = null;
        if (!$user->hasNearestOffice()) {
            $nearestOfficeForm = $this->createForm(NearestOfficeType::class, $user, [
                'action' => $this->generateUrl('member_nearest_office'),
            ])->createView();
        }

        // Seules les entreprises à jour de cotisation apparaissent dans l'annuaire.
        $companyPublicProfileMissing = [];
        // Les formations font partie de la visibilité offerte aux sponsors : on rappelle de les renseigner.
        $sponsorWithoutFormations = false;
        if ($this->isGranted('ROLE_COMPANY_MANAGER') && $user->getCompanyId()) {
            $companyMember = $this->companyMemberRepository->findWithLastSubscription((int) $user->getCompanyId());
            if (null !== $companyMember && $companyMember->hasUpToDateMembershipFee()) {
                $companyPublicProfileMissing = $companyMember->getMissingPublicProfileInformation();
            }
            $sponsorWithoutFormations = null !== $companyMember
                && !$companyMember->proposeDesFormations()
                && [] !== $this->sponsoringAnnuelRepository->findEnCours($this->clock->now(), $companyMember);
        }

        return $this->view->render('site/member/index.html.twig', [
            'nearest_office_form' => $nearestOfficeForm,
            'company_public_profile_missing' => $companyPublicProfileMissing,
            'sponsor_without_formations' => $sponsorWithoutFormations,
            'formations_disponibles' => $this->annuaireEntreprisesLoader->formationsDisponibles(),
            'badges' => $this->badgesComputer->getBadges($user),
            'user' => $user,
            'has_member_subscribed_to_techletter' => $this->newsletterInscriptionRepository->hasUserSubscribed($user),
            'membership_fee_call_to_update' => null === $daysBeforeMembershipExpiration || $daysBeforeMembershipExpiration < self::DAYS_BEFORE_CALL_TO_UPDATE,
            'has_up_to_date_membership_fee' => $user->hasUpToDateMembershipFee(),
            'office_label' => $user->getNearestOfficeLabel($this->antenneRepository),
            'has_general_meeting_planned' => $hasGeneralMeetingPlanned,
            'has_user_rspved_to_next_general_meeting' => $this->presenceRepository->hasUserRspvedToLastGeneralMeeting($user),
            'membershipfee_end_date' => $dateFinCotisation,
            'display_link_to_general_meeting_vote' => $displayLinkToGeneralMeetingVote,
        ]);
    }
}
