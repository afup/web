<?php

declare(strict_types=1);

namespace AppBundle\Rgpd;

use AppBundle\Association\MemberType;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Anonymise en base les billets, les factures et les fiches de conférencier d'une personne.
 *
 * Les lignes restent : elles portent la comptabilité, les statistiques et les conférences publiées,
 * qui peuvent avoir d'autres conférenciers.
 */
final class AnonymisationBilletsEtConferences
{
    /** Domaine réservé (RFC 2606) : aucun email ne peut y être reçu. */
    private const string DOMAINE = '@example.invalid';

    /**
     * @return array<string, int> Nombre de lignes traitées par table
     */
    public static function anonymiser(Connection $connection, int $idCompte, BilletsEtConferences $elements, \DateTimeImmutable $maintenant): array
    {
        self::figerNomSurLesFactures($connection, $elements->billets, PurgeFactures::limitePaiement($maintenant));
        self::marquerFactures($connection, $elements->factures);

        foreach ($elements->billets as $id) {
            $connection->update('afup_inscription_forum', [
                'nom' => 'supprimé',
                'prenom' => 'Compte',
                'email' => self::emailPour(self::alias()),
                'civilite' => '',
                'genre' => null,
                'telephone' => null,
                'commentaires' => null,
                // Celles de la facture, imprimées dessus, sont gardées jusqu'à l'échéance
                'informations_reglement' => null,
                'citer_societe' => 0,
                'newsletter_afup' => 0,
                'mail_partenaire' => 0,
                'nearest_office' => null,
                'qr_code' => null,
            ], ['id' => $id]);
        }

        // C'est le compte qui a acheté : le lien peut se trouver sur les billets d'autres personnes
        $connection->update(
            'afup_inscription_forum',
            ['id_member' => null, 'member_type' => null],
            ['id_member' => $idCompte, 'member_type' => MemberType::MemberPhysical->value],
        );

        foreach (array_keys($elements->conferenciers) as $id) {
            $connection->update('afup_conferenciers', [
                // Affiché sur les pages publiques des conférences
                'nom' => 'anonyme',
                'prenom' => 'Speaker',
                'email' => self::emailPour(self::alias()),
                'personne_id' => null,
                'user_github' => null,
                'civilite' => '',
                'genre' => null,
                'societe' => null,
                'ville' => null,
                'phone_number' => null,
                'biographie' => null,
                'twitter' => null,
                'mastodon' => null,
                'linkedin' => null,
                'bluesky' => null,
                'photo' => null,
                'will_attend_speakers_diner' => null,
                'has_special_diet' => null,
                'special_diet_description' => null,
                'hotel_nights' => null,
                'referent_person' => null,
                'referent_person_email' => null,
                'mic_type' => null,
            ], ['conferencier_id' => $id]);
        }

        // Les votes du CFP font référence au compte GitHub : il est anonymisé, pas supprimé
        foreach ($elements->comptesGithub as $id) {
            $connection->update('afup_user_github', [
                'github_id' => 0,
                'login' => self::alias(),
                'name' => null,
                'company' => null,
                'profile_url' => '',
                'avatar_url' => '',
                'afup_crew' => 0,
            ], ['id' => $id]);
        }

        return [
            'afup_inscription_forum' => count($elements->billets),
            'afup_facturation_forum' => count($elements->factures),
            'afup_conferenciers' => count($elements->conferenciers),
            // Le slug de la page publique contient le nom
            'afup_conferenciers_personnes' => (int) $connection->executeStatement(
                'DELETE FROM afup_conferenciers_personnes WHERE id IN (:ids)',
                ['ids' => $elements->personnes],
                ['ids' => ArrayParameterType::INTEGER],
            ),
            'afup_user_github' => count($elements->comptesGithub),
        ];
    }

    /**
     * Le PDF d'une facture d'évènement est généré à la demande et cite chaque personne inscrite.
     *
     * @param list<int> $billets
     */
    private static function figerNomSurLesFactures(Connection $connection, array $billets, int $limitePaiement): void
    {
        $connection->executeStatement(
            "UPDATE afup_inscription_forum billet
            INNER JOIN afup_facturation_forum facture ON facture.reference = billet.reference
            SET billet.nom_facture = CONCAT(billet.prenom, ' ', billet.nom)
            WHERE billet.id IN (:ids) AND NOT " . PurgeFactures::sansPieceComptable('billet.date'),
            ['ids' => $billets, 'limitePaiement' => $limitePaiement],
            ['ids' => ArrayParameterType::INTEGER],
        );
    }

    /**
     * PurgeFactures efface le nom et l'adresse à l'échéance. L'email n'est pas imprimé sur la facture :
     * il n'y a pas de raison de le garder jusque-là.
     *
     * @param list<string> $references
     */
    private static function marquerFactures(Connection $connection, array $references): void
    {
        $connection->executeStatement(
            "UPDATE afup_facturation_forum
            SET identite_a_purger = 1, email = :email
            WHERE reference IN (:references)",
            ['references' => $references, 'email' => self::emailPour('supprime')],
            ['references' => ArrayParameterType::STRING],
        );
    }

    /**
     * Différent pour chaque ligne : deux lignes ne doivent pas pouvoir être rapprochées par leur email.
     */
    public static function alias(): string
    {
        return 'supprime-' . bin2hex(random_bytes(10));
    }

    public static function emailPour(string $alias): string
    {
        return $alias . self::DOMAINE;
    }

    /**
     * Une commande peut être payée après l'effacement : il n'y a plus personne à qui écrire.
     */
    public static function estEmailEfface(?string $email): bool
    {
        return str_ends_with((string) $email, self::DOMAINE);
    }
}
