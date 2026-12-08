<?php

declare(strict_types=1);

namespace AppBundle\Association\SponsoringAnnuel;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\Repository\SponsoringAnnuelRepository;
use AppBundle\Association\Model\Repository\UserRepository;
use AppBundle\Email\Mailer\MailUser;

/**
 * Envoie les rappels de renouvellement des sponsorings en cours : chaque rappel part une seule fois,
 * dès que son échéance est atteinte (un jour sans envoi est donc rattrapé le lendemain).
 */
class RappelsRenouvellement
{
    public function __construct(
        private readonly SponsoringAnnuelRepository $sponsoringAnnuelRepository,
        private readonly UserRepository $userRepository,
        private readonly RappelRenouvellementMailer $mailer,
    ) {}

    /**
     * @param bool $simulation liste les rappels dus sans les envoyer
     *
     * @return list<RappelDu>
     */
    public function envoyer(\DateTimeImmutable $maintenant, bool $simulation = false): array
    {
        $rappels = [];
        foreach ($this->sponsoringAnnuelRepository->findEnCours($maintenant) as $sponsoring) {
            $suivi = SuiviSponsoring::fromSponsorings($this->sponsoringAnnuelRepository->findByEntreprise($sponsoring->entreprise), $maintenant);
            $rappel = $suivi->getRappelRenouvellement($sponsoring);
            if ($rappel === null || $sponsoring->isRappelEnvoye($rappel)) {
                continue;
            }

            $gestionnaires = $this->getGestionnaires($sponsoring->entreprise);
            $destinataires = array_map(static fn(MailUser $gestionnaire): string => $gestionnaire->getEmail(), $gestionnaires);

            $envoye = false;
            if (!$simulation) {
                $envoye = $this->mailer->envoyer($sponsoring, $rappel, $gestionnaires);
                if ($envoye) {
                    $sponsoring->marquerRappelEnvoye($rappel, $maintenant);
                    $this->sponsoringAnnuelRepository->save($sponsoring);
                }
            }

            $rappels[] = new RappelDu($sponsoring, $rappel, $destinataires, $envoye);
        }

        return $rappels;
    }

    /**
     * Tous les gestionnaires, quel que soit leur état : il ne reflète que la cotisation de l'entreprise.
     *
     * @return list<MailUser>
     */
    private function getGestionnaires(CompanyMember $entreprise): array
    {
        $gestionnaires = [];
        foreach ($this->userRepository->search(companyId: $entreprise->id, onlyActive: false, isCompanyManager: true) as $user) {
            $gestionnaires[] = new MailUser($user->getEmail(), $user->getFirstName() . ' ' . $user->getLastName());
        }

        return $gestionnaires;
    }
}
