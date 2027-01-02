<?php

declare(strict_types=1);

namespace AppBundle\Rgpd;

use AppBundle\Mailchimp\Mailchimp;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Supprime définitivement un contact des listes Mailchimp de l'AFUP.
 *
 * Les membres et la newsletter publique partagent un compte, donc un client d'API ; la veille a le sien.
 */
final readonly class SuppressionMailchimp
{
    public const string LISTE_MEMBRES = 'membres';
    public const string LISTE_NEWSLETTER = 'newsletter';
    public const string LISTE_VEILLE = 'veille';

    public function __construct(
        #[Autowire(service: 'app.mailchimp_api')]
        private Mailchimp $mailchimp,
        #[Autowire('%env(MAILCHIMP_MEMBERS_LIST)%')]
        private string $idListeMembres,
        #[Autowire('%env(MAILCHIMP_SUBSCRIBERS_LIST)%')]
        private string $idListeNewsletter,
        #[Autowire(service: 'app.mailchimp_techletter_api')]
        private Mailchimp $mailchimpVeille,
        #[Autowire('%env(MAILCHIMP_TECHLETTER_LIST)%')]
        private string $idListeVeille,
        private LoggerInterface $logger,
    ) {}

    /**
     * @param list<string> $emails
     *
     * @return array<string, string> Statut (valeur de StatutTraitement) par liste
     */
    public function supprimer(array $emails): array
    {
        return [
            self::LISTE_MEMBRES => $this->supprimerDeLaListe($this->mailchimp, self::LISTE_MEMBRES, $this->idListeMembres, $emails)->value,
            self::LISTE_NEWSLETTER => $this->supprimerDeLaListe($this->mailchimp, self::LISTE_NEWSLETTER, $this->idListeNewsletter, $emails)->value,
            self::LISTE_VEILLE => $this->supprimerDeLaListe($this->mailchimpVeille, self::LISTE_VEILLE, $this->idListeVeille, $emails)->value,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statutsEnAttente(): array
    {
        return [
            self::LISTE_MEMBRES => StatutTraitement::EnAttente->value,
            self::LISTE_NEWSLETTER => StatutTraitement::EnAttente->value,
            self::LISTE_VEILLE => StatutTraitement::EnAttente->value,
        ];
    }

    /**
     * @param list<string> $emails
     */
    private function supprimerDeLaListe(Mailchimp $mailchimp, string $nomListe, string $idListe, array $emails): StatutTraitement
    {
        $statut = StatutTraitement::Fait;

        foreach ($emails as $email) {
            try {
                $mailchimp->deletePermanently($idListe, $email);
            } catch (\Throwable $e) {
                // Le message de l'exception n'est pas journalisé : il pourrait contenir l'email à effacer.
                $this->logger->error('Effacement RGPD : échec de la suppression Mailchimp', [
                    'liste' => $nomListe,
                    'exception' => $e::class,
                    'code' => $e->getCode(),
                ]);
                $statut = StatutTraitement::Echec;
            }
        }

        return $statut;
    }
}
