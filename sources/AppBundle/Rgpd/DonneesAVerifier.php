<?php

declare(strict_types=1);

namespace AppBundle\Rgpd;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Compte les données liées à la personne par son email ou son nom mais que l'effacement du compte ne
 * traite pas : elles demandent une décision au cas par cas.
 */
final readonly class DonneesAVerifier
{
    private const array COLONNES_EMAIL = [
        'Invitations à co-présenter une conférence' => ['afup_sessions_invitation', 'email'],
        'Suggestions de conférenciers envoyées' => ['afup_speaker_suggestion', 'suggester_email'],
        'Contact de personnes morales' => ['afup_personnes_morales', 'email'],
        'Devis et factures' => ['afup_compta_facture', 'email'],
    ];

    public function __construct(private EntityManagerInterface $entityManager) {}

    /**
     * @return array<string, int> Nombre de lignes par libellé, sans les libellés à zéro
     */
    public function compter(BilletsEtConferences $elements): array
    {
        $autreNom = 'avec le même email mais un autre nom';
        $autreEmail = 'avec le même nom mais un autre email';
        $resultat = array_filter([
            self::libelle('Billets ' . $autreNom, $elements->billetsAutreNom) => count($elements->billetsAutreNom),
            self::libelle('Billets ' . $autreEmail, $elements->billetsAutreEmail) => count($elements->billetsAutreEmail),
            self::libelleFactures($autreNom, $elements->facturesAutreNom) => count($elements->facturesAutreNom),
            self::libelleFactures($autreEmail, $elements->facturesAutreEmail) => count($elements->facturesAutreEmail),
            self::libelle('Fiches de conférencier ' . $autreNom, $elements->conferenciersAutreNom) => count($elements->conferenciersAutreNom),
            self::libelle('Fiches de conférencier ' . $autreEmail, $elements->conferenciersAutreEmail) => count($elements->conferenciersAutreEmail),
            self::libelle('Fiches de conférencier liées mais à un autre nom', $elements->conferenciersLies) => count($elements->conferenciersLies),
            self::libelle('Pages publiques de conférencier aussi liées à une fiche à un autre nom', $elements->personnesPartagees) => count($elements->personnesPartagees),
            self::libelle('Comptes GitHub aussi liés à une fiche à un autre nom', $elements->comptesGithubPartages) => count($elements->comptesGithubPartages),
            'Conférences à relire (titre, résumé, notes internes, verbatim, transcription, vidéo, support, posts, interview, pages externes)' => count($elements->conferences),
        ]);
        foreach (self::COLONNES_EMAIL as $libelle => [$table, $colonne]) {
            $nombre = $this->entityManager->getConnection()->fetchOne(
                sprintf('SELECT COUNT(*) FROM %s WHERE LOWER(%s) IN (:emails)', $table, $colonne),
                ['emails' => $elements->emails],
                ['emails' => ArrayParameterType::STRING],
            );
            if (is_numeric($nombre) && (int) $nombre > 0) {
                $resultat[$libelle] = (int) $nombre;
            }
        }

        return $resultat;
    }

    /**
     * Les ids permettent de retrouver les lignes une fois l'email effacé du compte.
     *
     * @param list<int> $ids
     */
    private static function libelle(string $libelle, array $ids): string
    {
        return sprintf('%s (ids : %s)', $libelle, implode(', ', $ids));
    }

    /**
     * Fin de la référence seulement, le reste peut contenir des lettres du nom : la recherche comptable la trouve.
     *
     * @param list<string> $references
     */
    private static function libelleFactures(string $precision, array $references): string
    {
        return sprintf(
            'Factures d\'évènement %s (fin des références : %s)',
            $precision,
            implode(', ', array_map(static fn(string $reference): string => substr($reference, -5), $references)),
        );
    }
}
