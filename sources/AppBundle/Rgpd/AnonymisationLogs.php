<?php

declare(strict_types=1);

namespace AppBundle\Rgpd;

use AppBundle\Association\Model\User;
use Doctrine\DBAL\Connection;

/**
 * Retire du texte des logs d'audit le nom complet, les emails, les logins et le slug public d'une personne.
 *
 * Fait au mieux : un homonyme est aussi masqué, et une formulation inhabituelle peut être manquée.
 */
final class AnonymisationLogs
{
    private const string REMPLACEMENT = '[effacé]';

    public static function anonymiser(Connection $connection, User $user, BilletsEtConferences $elements): int
    {
        $termes = self::termes($user, $elements);
        if ($termes === []) {
            return 0;
        }

        $conditions = [];
        $parametres = [];
        foreach (array_values(array_unique(array_column($termes, 'recherche'))) as $i => $recherche) {
            $conditions[] = "LOWER(texte) LIKE LOWER(:terme$i)";
            // addcslashes : « _ » et « % » sont des jokers de LIKE, « \ » son caractère d'échappement
            $parametres["terme$i"] = '%' . addcslashes($recherche, '\\%_') . '%';
        }

        $lignes = $connection->fetchAllAssociative(
            'SELECT id, texte FROM afup_logs WHERE ' . implode(' OR ', $conditions),
            $parametres,
        );

        $motifs = array_column($termes, 'motif');
        $nombre = 0;
        foreach ($lignes as $ligne) {
            $texte = $ligne['texte'];
            if (!is_string($texte)) {
                continue;
            }

            $anonymise = preg_replace($motifs, self::REMPLACEMENT, $texte);
            if ($anonymise === null) {
                throw new \RuntimeException('Impossible d\'anonymiser un log : ' . preg_last_error_msg());
            }
            if ($anonymise !== $texte) {
                // Colonne limitée à 255 caractères : le remplacement peut être plus long que le terme
                $connection->update('afup_logs', ['texte' => mb_substr($anonymise, 0, 255)], ['id' => $ligne['id']]);
                $nombre++;
            }
        }

        return $nombre;
    }

    /**
     * @return list<array{recherche: string, motif: string}> La recherche SQL présélectionne, le motif remplace des mots entiers
     */
    private static function termes(User $user, BilletsEtConferences $elements): array
    {
        $termes = [];

        foreach ($elements->emails as $email) {
            $termes[] = ['recherche' => $email, 'motif' => self::motif(preg_quote($email, '/'), 'iu')];
        }

        // Un prénom ou un nom seul est trop ambigu pour être masqué
        $prenom = trim((string) $user->getFirstName());
        $nom = trim((string) $user->getLastName());
        if ($prenom !== '' && $nom !== '') {
            // « Prénom Nom », « Nom Prénom » ou « Nom - Prénom »
            foreach ([[$prenom, $nom], [$nom, $prenom]] as [$premier, $second]) {
                $termes[] = [
                    'recherche' => $nom,
                    'motif' => self::motif(preg_quote($premier, '/') . '\s+(?:-\s+)?' . preg_quote($second, '/'), 'iu'),
                ];
            }
        }

        foreach ($elements->slugs as $slug) {
            // Un slug d'un seul mot est trop ambigu, comme un prénom ou un nom seul
            if (str_contains($slug, '-')) {
                $termes[] = ['recherche' => $slug, 'motif' => self::motif(preg_quote($slug, '/'), 'iu')];
            }
        }

        // Sensible à la casse : un login peut aussi être un mot courant
        foreach ([trim((string) $user->getUsername()), ...$elements->loginsGithub] as $login) {
            if ($login !== '') {
                $termes[] = ['recherche' => $login, 'motif' => self::motif(preg_quote($login, '/'), 'u')];
            }
        }

        return $termes;
    }

    /**
     * Le terme ne doit être ni précédé ni suivi d'un caractère de mot : « paul » n'est pas masqué dans « pauline ».
     */
    private static function motif(string $terme, string $options): string
    {
        return '/(?<![\p{L}\p{N}_@.-])' . $terme . '(?![\p{L}\p{N}_@-])/' . $options;
    }
}
