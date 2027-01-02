<?php

declare(strict_types=1);

namespace AppBundle\Rgpd;

use AppBundle\Association\MemberType;
use AppBundle\Association\Model\User;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\ORM\EntityManagerInterface;
use Webmozart\Assert\Assert;

use function Symfony\Component\String\u;

/**
 * Retrouve les billets, les factures et les fiches de conférencier d'une personne : presque rien ne les relie à son compte.
 *
 * L'email seul ne suffit pas : on peut acheter des billets pour des collègues avec le sien. Une ligne
 * n'est retenue que si le nom correspond aussi, sinon elle est signalée. À partir des fiches retenues,
 * on suit les liens déjà établis entre éditions, même personne (rattachement) ou même compte GitHub, avec
 * la même règle : un lien peut être une erreur.
 *
 * Le nom seul ne suffit pas non plus, à cause des homonymes : ces lignes sont seulement signalées.
 */
final readonly class RechercheBilletsEtConferences
{
    private const string FICHES = 'SELECT conferencier_id, id_forum, prenom, nom, email, personne_id, user_github FROM afup_conferenciers WHERE ';

    private const string BILLETS = 'SELECT id, id_forum, prenom, nom, email, reference FROM afup_inscription_forum WHERE ';
    private const string FACTURES = 'SELECT reference, prenom, nom, email FROM afup_facturation_forum WHERE ';

    public function __construct(private EntityManagerInterface $entityManager) {}

    public function rechercher(User $user): BilletsEtConferences
    {
        $id = (int) $user->getId();
        $nom = self::normaliser($user->getFirstName(), $user->getLastName());

        // Un billet acheté en étant connecté garde le lien avec le compte, même si son email a changé depuis
        $billetsDuCompte = array_filter($this->billets([], $id), static fn(array $billet): bool => self::nomIdentique($nom, $billet));
        [$emails, $emailsExclus] = $this->separerEmails([...EmailsDuCompte::lister($user), ...array_map(self::email(...), $billetsDuCompte)], $id);

        $candidates = self::parId($this->lignes(self::FICHES . 'LOWER(email) IN (:emails)', ['emails' => $emails]));
        $fiches = array_filter($candidates, static fn(array $fiche): bool => self::memeNom($nom, $fiche));
        $autres = array_diff_key($candidates, $fiches);
        [$fiches, $liees] = $this->suivreLesLiens($nom, $fiches);

        // Une fiche peut avoir un autre email que le compte. Si elle n'a pas de nom, son email ne sert qu'à la
        // recherche : une fiche liée par erreur ne doit pas faire supprimer le contact de quelqu'un d'autre.
        [$emailsFiches, $exclus] = $this->separerEmails(array_map(self::email(...), array_values($fiches)), $id);
        $fichesNommees = array_filter($fiches, static fn(array $fiche): bool => self::nomIdentique($nom, $fiche));
        $emailsSurs = [...$emails, ...array_intersect($emailsFiches, array_map(self::email(...), $fichesNommees))];
        $emails = self::sansDoublon([...$emails, ...$emailsFiches]);
        $emailsExclus = self::sansDoublon([...$emailsExclus, ...$exclus]);

        $billets = [];
        $billetsAutreNom = [];
        $references = [];
        $evenements = [];
        foreach ($this->billets($emails, $id) as $billet) {
            $memeEmail = in_array(self::email($billet), $emails, true);
            if (self::estRetenue($nom, $billet, $memeEmail)) {
                $billets[] = self::entier($billet['id']);
                $evenements[] = self::entier($billet['id_forum']);
                $references[] = (string) $billet['reference'];
            } elseif ($memeEmail) {
                $billetsAutreNom[] = self::entier($billet['id']);
            }
            // Sinon : billet pris pour quelqu'un d'autre, qui a son propre email
        }

        [$factures, $facturesAutreNom] = $this->factures($nom, $emails, self::sansDoublon($references));

        // Ce qui a le même nom mais n'a pas été retenu : homonyme, ou ancien email de la personne
        $homonymes = array_diff_key(self::parId($this->memeNomEnBase($nom, self::FICHES)), $fiches);
        $billetsHomonymes = self::valeurs($this->memeNomEnBase($nom, self::BILLETS), 'id');
        $facturesHomonymes = array_map(
            static fn(array $facture): string => (string) $facture['reference'],
            $this->memeNomEnBase($nom, self::FACTURES),
        );

        $liees = array_diff_key($liees, $autres);
        $personnes = self::valeurs($fiches, 'personne_id');
        $comptesGithub = self::valeurs($fiches, 'user_github');
        // Toutes les fiches à un autre nom, trouvées par leur email ou par un lien
        $autresNoms = $autres + $liees;
        $personnesPartagees = array_values(array_intersect($personnes, self::valeurs($autresNoms, 'personne_id')));
        $comptesGithubPartages = array_values(array_intersect($comptesGithub, self::valeurs($autresNoms, 'user_github')));
        $personnes = array_values(array_diff($personnes, $personnesPartagees));
        $comptesGithub = array_values(array_diff($comptesGithub, $comptesGithubPartages));
        $conferenciers = array_map(static fn(array $fiche): int => self::entier($fiche['id_forum']), $fiches);

        return new BilletsEtConferences(
            billets: $billets,
            billetsAutreNom: $billetsAutreNom,
            billetsAutreEmail: array_values(array_diff($billetsHomonymes, $billets)),
            factures: $factures,
            facturesAutreNom: $facturesAutreNom,
            facturesAutreEmail: array_values(array_diff($facturesHomonymes, $factures)),
            conferenciers: $conferenciers,
            conferenciersAutreNom: array_keys($autres),
            conferenciersAutreEmail: array_keys($homonymes),
            conferenciersLies: array_keys($liees),
            fiches: $this->detailler($fiches, $autresNoms + $homonymes),
            personnes: $personnes,
            personnesPartagees: $personnesPartagees,
            comptesGithub: $comptesGithub,
            comptesGithubPartages: $comptesGithubPartages,
            conferences: $this->conferences(array_keys($fiches)),
            evenementsAVenir: $this->evenementsAVenir([...$evenements, ...array_values($conferenciers)]),
            emails: self::sansDoublon($emailsSurs),
            emailsExclus: $emailsExclus,
            slugs: $this->textes('SELECT slug FROM afup_conferenciers_personnes WHERE id IN (:ids)', $personnes),
            loginsGithub: $this->textes('SELECT login FROM afup_user_github WHERE id IN (:ids)', $comptesGithub),
        );
    }

    /**
     * Met de côté les emails principaux d'autres comptes : l'email Slack, par exemple, n'est pas unique.
     *
     * @param list<string> $emails
     *
     * @return array{list<string>, list<string>} Emails à utiliser, puis emails exclus
     */
    private function separerEmails(array $emails, int $idCompte): array
    {
        $emails = self::sansDoublon($emails);
        $lignes = $this->lignes(
            'SELECT email FROM afup_personnes_physiques WHERE LOWER(email) IN (:emails) AND id NOT IN (:compte)',
            ['emails' => $emails, 'compte' => [$idCompte]],
        );
        $exclus = self::sansDoublon(array_map(self::email(...), $lignes));

        return [array_values(array_diff($emails, $exclus)), $exclus];
    }

    /**
     * Billets à ces emails, et billets achetés avec le compte, quel que soit leur nom.
     *
     * @param list<string> $emails
     *
     * @return list<array<string, scalar|null>>
     */
    private function billets(array $emails, int $idCompte): array
    {
        // id_member est l'id d'une personne morale pour les autres valeurs de member_type
        return $this->lignes(
            self::BILLETS . 'LOWER(email) IN (:emails) OR (id_member IN (:compte) AND member_type = ' . MemberType::MemberPhysical->value . ') ORDER BY id',
            ['emails' => $emails, 'compte' => [$idCompte]],
        );
    }

    /**
     * @param string $select Requête jusqu'à « WHERE », avec les colonnes prenom et nom
     *
     * @return list<array<string, scalar|null>>
     */
    private function memeNomEnBase(string $nom, string $select): array
    {
        if ($nom === '') {
            return [];
        }

        // Présélection sans tenir compte des accents, de la casse, ni de l'ordre des mots
        $conditions = [];
        $parametres = [];
        foreach (explode(' ', $nom) as $i => $mot) {
            $conditions[] = "CONCAT_WS(' ', prenom, nom) COLLATE utf8mb4_unicode_ci LIKE :mot$i";
            $parametres["mot$i"] = '%' . $mot . '%';
        }
        /** @var list<array<string, scalar|null>> $lignes */
        $lignes = $this->entityManager->getConnection()->fetchAllAssociative($select . implode(' AND ', $conditions) . ' ORDER BY 1', $parametres);

        return array_values(array_filter($lignes, static fn(array $ligne): bool => self::nomIdentique($nom, $ligne)));
    }

    /**
     * @param array<int, array<string, scalar|null>> $aEffacer
     * @param array<int, array<string, scalar|null>> $aVerifier
     *
     * @return list<FicheConferencier>
     */
    private function detailler(array $aEffacer, array $aVerifier): array
    {
        $fiches = $aEffacer + $aVerifier;
        $evenements = [];
        foreach ($this->lignes('SELECT id, titre FROM afup_forum WHERE id IN (:ids)', ['ids' => self::valeurs($fiches, 'id_forum')]) as $evenement) {
            $evenements[self::entier($evenement['id'])] = (string) $evenement['titre'];
        }

        $details = [];
        foreach ($fiches as $id => $fiche) {
            $details[] = new FicheConferencier(
                $id,
                trim($fiche['prenom'] . ' ' . $fiche['nom']),
                (string) $fiche['email'],
                $evenements[self::entier($fiche['id_forum'])] ?? '',
                isset($aEffacer[$id]),
            );
        }

        return $details;
    }

    /**
     * Factures d'évènement de la personne, trouvées par son email ou par ses billets : l'acheteur
     * peut avoir pris des billets pour d'autres, ou avec un autre email.
     *
     * @param list<string> $emails
     * @param list<string> $references Références des billets de la personne
     *
     * @return array{list<string>, list<string>} Références des factures à son nom, puis de celles au même email mais à un autre nom
     */
    private function factures(string $nom, array $emails, array $references): array
    {
        $factures = [];
        $autres = [];
        $lignes = $this->lignes(
            self::FACTURES . 'LOWER(email) IN (:emails) OR reference IN (:references) ORDER BY reference',
            ['emails' => $emails, 'references' => $references],
        );
        foreach ($lignes as $facture) {
            $memeEmail = in_array(self::email($facture), $emails, true);
            if (self::estRetenue($nom, $facture, $memeEmail)) {
                $factures[] = (string) $facture['reference'];
            } elseif ($memeEmail) {
                $autres[] = (string) $facture['reference'];
            }
        }

        return [$factures, $autres];
    }

    /**
     * @param array<int, array<string, scalar|null>> $fiches
     *
     * @return array{array<int, array<string, scalar|null>>, array<int, array<string, scalar|null>>} Fiches retenues, puis fiches liées mais à un autre nom
     */
    private function suivreLesLiens(string $nom, array $fiches): array
    {
        $autres = [];
        // Une fiche ajoutée peut en amener d'autres : on continue tant que la liste grandit
        do {
            $nombre = count($fiches);
            $liees = self::parId($this->lignes(self::FICHES . 'personne_id IN (:personnes) OR user_github IN (:comptes)', [
                'personnes' => self::valeurs($fiches, 'personne_id'),
                'comptes' => self::valeurs($fiches, 'user_github'),
            ]));
            $retenues = array_filter($liees, static fn(array $fiche): bool => self::memeNom($nom, $fiche));
            $fiches += $retenues;
            // Leurs propres liens ne sont pas suivis : ils mèneraient aux données de quelqu'un d'autre
            $autres += array_diff_key($liees, $retenues);
        } while (count($fiches) > $nombre);

        return [$fiches, $autres];
    }

    /**
     * @param list<int> $conferenciers
     *
     * @return array<int, string> Titre par id
     */
    private function conferences(array $conferenciers): array
    {
        $lignes = $this->lignes(
            'SELECT DISTINCT lien.session_id, conference.titre FROM afup_conferenciers_sessions lien
            LEFT JOIN afup_sessions conference ON conference.session_id = lien.session_id
            WHERE lien.conferencier_id IN (:ids) ORDER BY lien.session_id',
            ['ids' => $conferenciers],
        );

        $conferences = [];
        foreach ($lignes as $ligne) {
            $conferences[self::entier($ligne['session_id'])] = (string) $ligne['titre'];
        }

        return $conferences;
    }

    /**
     * @param list<int> $evenements
     *
     * @return list<string>
     */
    private function evenementsAVenir(array $evenements): array
    {
        return $this->textes('SELECT titre FROM afup_forum WHERE id IN (:ids) AND date_fin >= CURDATE() ORDER BY date_debut', $evenements);
    }

    /**
     * @param list<int> $ids
     *
     * @return list<string> Valeurs de la première colonne
     */
    private function textes(string $sql, array $ids): array
    {
        $textes = $this->entityManager->getConnection()->fetchFirstColumn($sql, ['ids' => $ids], ['ids' => ArrayParameterType::INTEGER]);
        Assert::allString($textes);

        return $textes;
    }

    /**
     * @param array<string, list<int|string>> $parametres
     *
     * @return list<array<string, scalar|null>>
     */
    private function lignes(string $sql, array $parametres): array
    {
        /** @var list<array<string, scalar|null>> $lignes */
        $lignes = $this->entityManager->getConnection()->fetchAllAssociative(
            $sql,
            $parametres,
            array_map(static fn(): ArrayParameterType => ArrayParameterType::STRING, $parametres),
        );

        return $lignes;
    }

    /**
     * @param list<array<string, scalar|null>> $fiches
     *
     * @return array<int, array<string, scalar|null>>
     */
    private static function parId(array $fiches): array
    {
        return array_combine(self::valeurs($fiches, 'conferencier_id'), $fiches);
    }

    /**
     * @param array<int, array<string, scalar|null>> $lignes
     *
     * @return list<int>
     */
    private static function valeurs(array $lignes, string $colonne): array
    {
        $valeurs = array_filter(array_column($lignes, $colonne), static fn(mixed $valeur): bool => $valeur !== null);

        return array_values(array_unique(array_map(self::entier(...), $valeurs)));
    }

    /**
     * Trouvée autrement que par son email, une ligne sans nom peut être celle de quelqu'un d'autre, ou d'une société.
     *
     * @param array<string, scalar|null> $ligne
     */
    private static function estRetenue(string $nom, array $ligne, bool $memeEmail): bool
    {
        return self::nomIdentique($nom, $ligne) || ($memeEmail && self::memeNom($nom, $ligne));
    }

    /**
     * @param array<string, scalar|null> $ligne
     */
    private static function memeNom(string $nom, array $ligne): bool
    {
        $nomLigne = self::normaliser((string) $ligne['prenom'], (string) $ligne['nom']);

        // Sans nom, la ligne ne désigne personne d'autre
        return $nomLigne === '' || $nomLigne === $nom;
    }

    /**
     * @param array<string, scalar|null> $ligne
     */
    private static function nomIdentique(string $nom, array $ligne): bool
    {
        return $nom !== '' && self::normaliser((string) $ligne['prenom'], (string) $ligne['nom']) === $nom;
    }

    /**
     * @param array<string, scalar|null> $ligne
     */
    private static function email(array $ligne): string
    {
        return mb_strtolower(trim((string) $ligne['email']));
    }

    /**
     * @param list<string> $textes
     *
     * @return list<string> Sans doublon ni valeur vide
     */
    private static function sansDoublon(array $textes): array
    {
        return array_values(array_unique(array_filter($textes, static fn(string $texte): bool => $texte !== '')));
    }

    /**
     * Sans accents, casse ni ponctuation, les mots triés : le nom et le prénom sont parfois inversés.
     */
    private static function normaliser(?string $prenom, ?string $nom): string
    {
        $mots = u($prenom . ' ' . $nom)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim()->split(' ');
        sort($mots);

        return implode(' ', $mots);
    }

    private static function entier(mixed $valeur): int
    {
        Assert::integerish($valeur);

        return (int) $valeur;
    }
}
