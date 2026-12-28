<?php

declare(strict_types=1);

namespace AppBundle\Rgpd;

use AppBundle\Association\MemberType;
use AppBundle\Event\Enum\InscriptionEtat;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Efface l'identité conservée sur les factures des comptes effacés une fois la durée légale passée.
 *
 * Les pièces comptables se gardent dix ans (article L123-22 du code de commerce), comptés depuis la clôture de
 * l'exercice, ici l'année civile. Seules les données figées par un effacement sont concernées : les
 * montants, les numéros et les factures des autres personnes ne changent pas.
 *
 * Le numéro d'une facture d'évènement peut contenir cinq lettres du nom (EventInvoiceReferenceGenerator) :
 * il reste, une facture ne se renumérote pas.
 */
final readonly class PurgeFactures
{
    /** Date d'une commande vue depuis « facture » : son premier billet, sinon son évènement. */
    private const string DATE_COMMANDE = 'COALESCE(
        (SELECT MIN(inscription.date) FROM afup_inscription_forum inscription WHERE inscription.reference = facture.reference),
        (SELECT UNIX_TIMESTAMP(evenement.date_debut) FROM afup_forum evenement WHERE evenement.id = facture.id_forum),
        0
    )';

    /** Un paiement en ligne peut aboutir après l'effacement : il lui faut alors une facture avec une identité. */
    private const int DELAI_PAIEMENT_EN_JOURS = 30;

    private const int DUREE_EN_ANNEES = 10;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock,
    ) {}

    /**
     * Condition SQL sur « facture » : commande gratuite, ou abandonnée sans qu'une facture ait été émise.
     *
     * L'état seul ne suffit pas : une commande annulée a pu être facturée avant. D'anciennes factures
     * envoyées peuvent ne pas avoir de date, d'où le test de facturation.
     *
     * Sauf si elle est annulée, une commande non payée n'est abandonnée qu'après un délai : même en erreur
     * ou refusé, son paiement peut être retenté. La requête doit définir le paramètre « limitePaiement ».
     *
     * @param string $dateCommande Expression SQL. MySQL interdit de relire dans une sous-requête la table
     *                             modifiée : une mise à jour des billets passe la date du billet.
     */
    public static function sansPieceComptable(string $dateCommande = self::DATE_COMMANDE): string
    {
        $nonPayee = implode(', ', [
            InscriptionEtat::Creee->value,
            InscriptionEtat::ErreurPaiement->value,
            InscriptionEtat::PaiementRefuse->value,
        ]);

        return '(facture.montant = 0 OR (
            COALESCE(facture.date_facture, 0) = 0 AND facture.facturation = 0 AND (
                facture.etat = ' . InscriptionEtat::Annulee->value . "
                OR (facture.etat IN ($nonPayee) AND $dateCommande < :limitePaiement)
            )
        ))";
    }

    public static function limitePaiement(\DateTimeImmutable $maintenant): int
    {
        return $maintenant->modify(sprintf('-%d days', self::DELAI_PAIEMENT_EN_JOURS))->getTimestamp();
    }

    /**
     * @return int Nombre de cotisations, de factures d'évènement et de billets purgés
     */
    public function purger(): int
    {
        return $this->entityManager->getConnection()->transactional($this->purgerEnBase(...));
    }

    private function purgerEnBase(Connection $connection): int
    {
        // Une facture de 2015 est dans l'exercice clos fin 2015 : elle est purgée à partir du 1er janvier 2026
        $maintenant = $this->clock->now();
        $limite = $maintenant->setDate((int) $maintenant->format('Y') - self::DUREE_EN_ANNEES, 1, 1)->setTime(0, 0);

        $limites = ['limite' => $limite->getTimestamp(), 'limitePaiement' => self::limitePaiement($maintenant)];

        // Les anciennes cotisations n'ont pas de date de facture. Leur date de début peut être bien antérieure à
        // l'émission (elle suit la cotisation précédente) : on prend l'année du numéro, « COTIS-2022-10 » ou
        // « 2022-10 », si elle est plus récente.
        // Une cotisation payée après l'effacement peut ne pas avoir de destinataire : on la retrouve par le compte.
        $cotisations = (int) $connection->executeStatement(
            "UPDATE afup_cotisations
            SET destinataire_facture = NULL, informations_reglement = NULL, reference_client = NULL
            WHERE type_personne = :typePersonne
            AND (destinataire_facture IS NOT NULL OR (
                (informations_reglement IS NOT NULL OR reference_client IS NOT NULL)
                AND id_personne IN (SELECT id FROM afup_personnes_physiques WHERE supprime_le IS NOT NULL)
            ))
            AND COALESCE(UNIX_TIMESTAMP(date_facture), GREATEST(date_debut, IF(
                numero_facture REGEXP '^(COTIS-)?(19|20)[0-9]{2}-',
                UNIX_TIMESTAMP(CONCAT(LEFT(REPLACE(numero_facture, 'COTIS-', ''), 4), '-12-31')),
                0
            ))) < :limite",
            ['limite' => $limites['limite'], 'typePersonne' => MemberType::MemberPhysical->value],
        );

        // Une commande sans pièce comptable n'a pas à être conservée : elle est purgée sans attendre dix ans.
        // Sans date de facture ni billet, l'échéance est comptée depuis l'évènement.
        // La société et son adresse peuvent désigner la personne, si elle est indépendante.
        $factures = (int) $connection->executeStatement(
            "UPDATE afup_facturation_forum facture
            SET facture.societe = NULL,
                facture.adresse = '',
                facture.code_postal = '',
                facture.ville = '',
                facture.informations_reglement = NULL,
                facture.prenom = 'Compte',
                facture.nom = 'supprimé',
                facture.identite_a_purger = 0
            WHERE facture.identite_a_purger = 1
            AND (" . self::sansPieceComptable() . " OR COALESCE(
                NULLIF(facture.date_facture, 0),
                (SELECT MIN(billet.date) FROM afup_inscription_forum billet WHERE billet.reference = facture.reference),
                (SELECT UNIX_TIMESTAMP(evenement.date_debut) FROM afup_forum evenement WHERE evenement.id = facture.id_forum)
            ) < :limite)",
            $limites,
        );

        $billets = (int) $connection->executeStatement(
            'UPDATE afup_inscription_forum billet
            INNER JOIN afup_facturation_forum facture ON facture.reference = billet.reference
            SET billet.nom_facture = NULL
            WHERE billet.nom_facture IS NOT NULL
            AND (' . self::sansPieceComptable('billet.date') . ' OR COALESCE(NULLIF(facture.date_facture, 0), billet.date) < :limite)',
            $limites,
        );

        return $cotisations + $factures + $billets;
    }
}
