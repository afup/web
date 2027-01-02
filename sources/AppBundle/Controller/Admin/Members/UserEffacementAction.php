<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Members;

use AppBundle\Association\Model\Repository\UserRepository;
use AppBundle\Association\Model\User;
use AppBundle\AuditLog\Audit;
use AppBundle\Rgpd\AssembleesAVenir;
use AppBundle\Rgpd\BilletsEtConferences;
use AppBundle\Rgpd\DonneesAVerifier;
use AppBundle\Rgpd\EffacementCompte;
use AppBundle\Rgpd\Entity\Effacement;
use AppBundle\Rgpd\Form\EffacementCompteType;
use AppBundle\Rgpd\RechercheBilletsEtConferences;
use AppBundle\Security\Authentication;
use AppBundle\Security\ManageUserVoter;
use PlanetePHP\FeedRepository;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
final class UserEffacementAction extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EffacementCompte $effacementCompte,
        private readonly RechercheBilletsEtConferences $recherche,
        private readonly DonneesAVerifier $donneesAVerifier,
        private readonly AssembleesAVenir $assembleesAVenir,
        private readonly FeedRepository $feedRepository,
        private readonly Authentication $authentication,
        private readonly Audit $audit,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(int $id, Request $request): Response
    {
        // search() renseigne aussi la dernière cotisation et la personne morale, et exclut les comptes effacés
        $user = $this->userRepository->search(userId: $id, onlyActive: false)->first();
        if (!$user instanceof User) {
            throw $this->createNotFoundException('Utilisateur non trouvé');
        }
        $this->denyAccessUnlessGranted(ManageUserVoter::MANAGE_USER, $user);

        // Le registre doit désigner la personne qui a réellement fait l'effacement
        if ($this->isGranted('IS_IMPERSONATOR')) {
            throw $this->createAccessDeniedException('Effacement impossible en étant connecté en tant qu\'une autre personne.');
        }

        $administrateur = $this->authentication->getAfupUser();
        if ((int) $administrateur->getId() === $id) {
            $this->addFlash('error', 'Vous ne pouvez pas effacer votre propre compte.');

            return $this->redirectToRoute('admin_members_user_list');
        }

        // Avant l'effacement, qui ne laisse plus rien à retrouver
        $elements = $this->recherche->rechercher($user);

        $form = $this->createForm(EffacementCompteType::class, null, ['email_attendu' => $user->getEmail()]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $dateDemande = $form->get('dateDemande')->getData();
            if (!$dateDemande instanceof \DateTimeImmutable) {
                throw new \LogicException('La date de la demande devrait être renseignée sur un formulaire valide.');
            }

            // La réindexation des conférences peut être longue, voir UpdateIndexationAction
            set_time_limit(240);

            try {
                $effacement = $this->effacementCompte->effacer($user, $dateDemande, (int) $administrateur->getId());
            } catch (\Exception $e) {
                // Le message de l'exception n'est pas journalisé : une erreur SQL contient les valeurs de la requête
                $this->logger->error('Effacement RGPD : échec', ['id' => $id, 'exception' => $e::class, 'code' => $e->getCode()]);
                $this->addFlash('error', 'Une erreur est survenue lors de l\'effacement du compte. Vérifiez dans le registre des effacements s\'il a été effectué.');

                return $this->redirectToRoute('admin_rgpd_effacements');
            }

            $this->audit->log('Effacement RGPD de la personne physique ' . $id);
            $this->ajouterMessages($elements, $effacement);

            return $this->redirectToRoute('admin_rgpd_effacements');
        }

        return $this->render('admin/members/user_effacement.html.twig', [
            'user' => $user,
            'form' => $form->createView(),
            'donnees_a_verifier' => $this->donneesAVerifier->compter($elements),
            'elements' => $elements,
            'pouvoirs_recus' => $this->assembleesAVenir->pouvoirsRecus($id),
            'flux' => $this->feedRepository->findBy(['userId' => $id]),
            'dernier_manager' => $this->estDernierManager($user),
        ]);
    }

    private function ajouterMessages(BilletsEtConferences $elements, Effacement $effacement): void
    {
        $this->addFlash('notice', sprintf('Le compte %d a été effacé. Pensez à désactiver à la main le compte Slack de la personne.', $effacement->idPersonnePhysique));

        $listes = $effacement->listesMailchimpATraiter();
        if ($listes !== []) {
            // Dernière occasion d'afficher ces emails : ils ne sont plus en base
            $this->addFlash('error', sprintf(
                'La suppression dans Mailchimp a échoué (listes : %s). Supprimez définitivement à la main : %s',
                implode(', ', $listes),
                htmlspecialchars(implode(', ', $elements->emails)),
            ));
        }

        if ($effacement->conferencesATraiter() !== []) {
            $this->addFlash('error', 'Le nettoyage des photos ou de la recherche des conférences a échoué : voir ce qui reste à faire dans le registre.');
        }
    }

    private function estDernierManager(User $user): bool
    {
        return $user->isMemberForCompany()
            && $user->hasRole('ROLE_COMPANY_MANAGER')
            && $this->userRepository->search(companyId: $user->getCompanyId(), onlyActive: false, isCompanyManager: true)->count() === 1;
    }
}
