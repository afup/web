<?php

declare(strict_types=1);

namespace AppBundle\Association\SponsoringAnnuel;

use AppBundle\Association\Entity\SponsoringAnnuel;
use AppBundle\Association\Enum\RappelRenouvellement;
use AppBundle\Email\Mailer\Mailer;
use AppBundle\Email\Mailer\MailUser;
use AppBundle\Email\Mailer\MailUserFactory;
use AppBundle\Email\Mailer\Message;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

class RappelRenouvellementMailer
{
    private const string SITE = 'https://afup.org';

    public function __construct(
        private readonly Mailer $mailer,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly Environment $twig,
    ) {}

    /**
     * Envoie le rappel aux gestionnaires de l'entreprise, avec sponsors@afup.org en copie.
     * Sans gestionnaire, le rappel part à sponsors@afup.org seul, pour que l'équipe relance elle-même.
     *
     * @param list<MailUser> $gestionnaires
     */
    public function envoyer(SponsoringAnnuel $sponsoring, RappelRenouvellement $rappel, array $gestionnaires): bool
    {
        $sponsors = MailUserFactory::sponsors();
        $message = new Message($this->getSujet($sponsoring, $rappel), $sponsors);

        if ($gestionnaires === []) {
            $message->addRecipient($sponsors);
        } else {
            foreach ($gestionnaires as $gestionnaire) {
                $message->addRecipient($gestionnaire);
            }
            $message->addCc($sponsors);
        }

        return $this->mailer->sendTransactional($message, $this->twig->render('mail_templates/sponsoring_rappel_renouvellement.html.twig', [
            'sponsoring' => $sponsoring,
            // Envoyé depuis le cron : sans requête HTTP, le routeur ne connaît pas le domaine.
            'url_suivi' => self::SITE . $this->urlGenerator->generate('member_sponsoring_annuel'),
        ]));
    }

    private function getSujet(SponsoringAnnuel $sponsoring, RappelRenouvellement $rappel): string
    {
        $sujet = sprintf("Votre sponsoring de l'AFUP se termine le %s", $sponsoring->dateFin->format('d/m/Y'));

        return $rappel === RappelRenouvellement::J20 ? 'Rappel : ' . lcfirst($sujet) : $sujet;
    }
}
