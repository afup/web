<?php

declare(strict_types=1);

namespace AppBundle\Rgpd;

use AppBundle\Accounting\Invoices\InvoiceGenerator;
use AppBundle\Association\MemberType;
use AppBundle\Association\Model\User;
use AppBundle\Rgpd\Entity\Effacement;
use AppBundle\Rgpd\Entity\Repository\EffacementRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Efface les données personnelles d'un compte (article 17 du RGPD).
 *
 * La ligne de afup_personnes_physiques est pseudonymisée et non supprimée : les cotisations, les votes
 * et les présences aux assemblées générales passées y font référence sans clé étrangère. Ces données restent donc
 * des données personnelles, rattachées à un identifiant sans nom.
 *
 * Tout passe par la connexion Doctrine, sans écriture par Ting : ce sont deux connexions
 * distinctes, qu'une même transaction ne peut pas couvrir.
 */
final readonly class EffacementCompte
{
    private const array SUPPRESSIONS_PAR_ID = [
        'afup_personnes_physiques_badge' => 'afup_personne_physique_id',
        'afup_password_reset_tokens' => 'user_id',
        'afup_techletter_subscriptions' => 'user_id',
        // user_id est toujours une personne physique, même pour la relance d'une personne morale
        'afup_subscription_reminder_log' => 'user_id',
    ];

    private const array SUPPRESSIONS_PAR_EMAIL = [
        'afup_techletter_unsubscriptions',
        'afup_personnes_morales_invitations',
        'afup_inscriptions_rappels',
    ];

    private const array DISSOCIATIONS = [
        'afup_oeuvres',
        'afup_tags',
        'afup_forum_sessions_commentaires',
    ];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private EffacementRepository $effacementRepository,
        private InvoiceGenerator $invoiceGenerator,
        private RechercheBilletsEtConferences $recherche,
        private DonneesAVerifier $donneesAVerifier,
        private SuppressionMailchimp $suppressionMailchimp,
        private NettoyageConferences $nettoyageConferences,
        private PurgeFactures $purgeFactures,
        private AssembleesAVenir $assembleesAVenir,
        private ClockInterface $clock,
    ) {}

    public function effacer(User $user, \DateTimeImmutable $dateDemande, int $idAdministrateur): Effacement
    {
        $elements = $this->recherche->rechercher($user);

        $effacement = $this->entityManager->getConnection()->transactional(
            fn(Connection $connection): Effacement => $this->effacerEnBase($connection, $user, $elements, $dateDemande, $idAdministrateur),
        );

        // Après le commit : ces suppressions sont définitives, un rollback ne les annulerait pas
        $effacement->bilan['mailchimp'] = $this->suppressionMailchimp->supprimer($elements->emails);
        $this->effacementRepository->save($effacement);

        // En dernier : la réindexation peut être longue
        $effacement->bilan['conferences'] = $this->nettoyageConferences->nettoyer($elements->conferenciers);
        if (!in_array(NettoyageConferences::PHOTOS, $effacement->conferencesATraiter(), true)) {
            // Ces ids ne servaient qu'à retrouver les photos à supprimer à la main
            $effacement->bilan['fichesConferencier'] = [];
        }
        $this->effacementRepository->save($effacement);

        return $effacement;
    }

    private function effacerEnBase(Connection $connection, User $user, BilletsEtConferences $elements, \DateTimeImmutable $dateDemande, int $idAdministrateur): Effacement
    {
        $id = (int) $user->getId();

        // Verrou : deux demandes simultanées ne doivent pas effacer deux fois le même compte
        $compte = $connection->fetchOne('SELECT id FROM afup_personnes_physiques WHERE id = :id AND supprime_le IS NULL FOR UPDATE', ['id' => $id]);
        if ($compte === false) {
            throw new \RuntimeException(sprintf('Le compte %d n\'existe pas ou a déjà été effacé.', $id));
        }

        $lignes = ['afup_cotisations' => $this->figerDestinataireFactures($connection, $user)];

        foreach (self::SUPPRESSIONS_PAR_ID as $table => $colonne) {
            $lignes[$table] = (int) $connection->delete($table, [$colonne => $id]);
        }

        foreach (self::SUPPRESSIONS_PAR_EMAIL as $table) {
            $lignes[$table] = (int) $connection->executeStatement(
                sprintf('DELETE FROM %s WHERE LOWER(email) IN (:emails)', $table),
                ['emails' => $elements->emails],
                ['emails' => ArrayParameterType::STRING],
            );
        }

        $lignes = [...$lignes, ...$this->supprimerFluxPlanete($connection, $id)];

        foreach (self::DISSOCIATIONS as $table) {
            $lignes[$table] = (int) $connection->update($table, ['id_personne_physique' => null], ['id_personne_physique' => $id]);
        }

        // Avant de retirer les pouvoirs : le registre garde les ids des membres à prévenir
        $pouvoirs = array_keys($this->assembleesAVenir->pouvoirsRecus($id));
        $lignes['afup_presences_assemblee_generale'] = $this->assembleesAVenir->retirer($id);

        $maintenant = $this->clock->now();
        $lignes = [...$lignes, ...AnonymisationBilletsEtConferences::anonymiser($connection, $id, $elements, $maintenant)];

        // Les factures les plus anciennes ont déjà dépassé la durée légale
        $this->purgeFactures->purger();

        $lignes['afup_logs'] = AnonymisationLogs::anonymiser($connection, $user, $elements);

        // Le login (30 caractères maximum) et l'email ont chacun un index unique
        $alias = AnonymisationBilletsEtConferences::alias();
        $login = (string) $user->getUsername();
        $lignes['afup_compta_facture'] = $login === '' ? 0 : (int) $connection->update('afup_compta_facture', ['envoye_par' => $alias], ['envoye_par' => $login]);
        $this->anonymiserCompte($connection, $id, $alias, $maintenant);

        $aVerifier = $this->donneesAVerifier->compter($elements);
        if ($pouvoirs !== []) {
            $aVerifier[sprintf('Membres à prévenir, leur pouvoir pour une assemblée générale à venir est annulé (ids : %s)', implode(', ', $pouvoirs))] = count($pouvoirs);
        }

        $effacement = new Effacement();
        $effacement->idPersonnePhysique = $id;
        $effacement->dateDemande = $dateDemande;
        $effacement->dateEffacement = $maintenant;
        $effacement->idAdministrateur = $idAdministrateur;
        $effacement->bilan = [
            'lignes' => $lignes,
            'mailchimp' => SuppressionMailchimp::statutsEnAttente(),
            'conferences' => NettoyageConferences::statutsEnAttente($elements->conferenciers),
            'fichesConferencier' => array_keys($elements->conferenciers),
            'aVerifier' => $aVerifier,
        ];
        $this->effacementRepository->save($effacement);

        return $effacement;
    }

    /**
     * Désactiver le flux ne suffirait pas : ses articles resteraient publics, avec leur auteur.
     *
     * @return array<string, int> Nombre de lignes supprimées par table
     */
    private function supprimerFluxPlanete(Connection $connection, int $id): array
    {
        return [
            // Les articles d'abord : le flux porte le lien avec la personne
            'afup_planete_billet' => (int) $connection->executeStatement(
                'DELETE article FROM afup_planete_billet article
                INNER JOIN afup_planete_flux flux ON flux.id = article.afup_planete_flux_id
                WHERE flux.id_personne_physique = :id',
                ['id' => $id],
            ),
            'afup_planete_flux' => (int) $connection->delete('afup_planete_flux', ['id_personne_physique' => $id]),
        ];
    }

    private function figerDestinataireFactures(Connection $connection, User $user): int
    {
        return (int) $connection->update(
            'afup_cotisations',
            [
                'destinataire_facture' => json_encode($this->invoiceGenerator->getInvoiceData($user), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'commentaires' => null,
                'token' => null,
            ],
            [
                'type_personne' => MemberType::MemberPhysical->value,
                'id_personne' => (int) $user->getId(),
            ],
        );
    }

    private function anonymiserCompte(Connection $connection, int $id, string $alias, \DateTimeImmutable $maintenant): void
    {
        $connection->update(
            'afup_personnes_physiques',
            [
                'nom' => 'supprimé',
                'prenom' => 'Compte',
                'login' => $alias,
                'email' => AnonymisationBilletsEtConferences::emailPour($alias),
                // N'est le hash d'aucun mot de passe : la connexion est impossible
                'mot_de_passe' => '!',
                'roles' => '[]',
                'etat' => User::STATUS_INACTIVE,
                'id_personne_morale' => 0,
                'civilite' => '',
                'genre' => null,
                'adresse' => '',
                'code_postal' => '',
                'ville' => '',
                'id_pays' => 'FR',
                'telephone_fixe' => null,
                'telephone_portable' => null,
                'compte_svn' => null,
                'nearest_office' => null,
                'slack_alternate_email' => null,
                'slack_invite_status' => User::SLACK_INVITE_STATUS_NONE,
                'needs_up_to_date_membership' => 0,
                'last_login' => null,
                'date_relance' => null,
                'supprime_le' => $maintenant->format('Y-m-d H:i:s'),
            ],
            ['id' => $id],
        );
    }
}
