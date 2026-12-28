<?php

declare(strict_types=1);

namespace AppBundle\Rgpd;

/**
 * Billets, factures et fiches de conférencier trouvés pour une personne, voir RechercheBilletsEtConferences.
 */
final readonly class BilletsEtConferences
{
    /**
     * @param list<int> $billets
     * @param list<int> $billetsAutreNom Même email mais autre nom : à vérifier à la main
     * @param list<int> $billetsAutreEmail Même nom mais autre email : à vérifier à la main
     * @param list<string> $factures Références des factures d'évènement au nom de la personne
     * @param list<string> $facturesAutreNom Même email mais autre nom : à vérifier à la main
     * @param list<string> $facturesAutreEmail Même nom mais autre email : à vérifier à la main
     * @param array<int, int> $conferenciers Id de l'évènement par id de fiche
     * @param list<int> $conferenciersAutreNom Même email mais autre nom : à vérifier à la main
     * @param list<int> $conferenciersAutreEmail Même nom mais autre email : à vérifier à la main
     * @param list<int> $conferenciersLies Même page publique ou même compte GitHub, mais autre nom : à vérifier à la main
     * @param list<FicheConferencier> $fiches Détail des fiches à effacer et à vérifier
     * @param list<int> $personnes Pages publiques (afup_conferenciers_personnes)
     * @param list<int> $personnesPartagees Pages aussi liées à une fiche à un autre nom : à vérifier à la main
     * @param list<int> $comptesGithub
     * @param list<int> $comptesGithubPartages Comptes aussi liés à une fiche à un autre nom : à vérifier à la main
     * @param array<int, string> $conferences Titre par id de conférence, proposée ou donnée
     * @param list<string> $evenementsAVenir
     * @param list<string> $emails Emails du compte, et des billets et fiches au même nom, en minuscules
     * @param list<string> $emailsExclus Emails principaux d'autres comptes : ils ne sont pas traités
     * @param list<string> $slugs Slugs des pages publiques
     * @param list<string> $loginsGithub
     */
    public function __construct(
        public array $billets,
        public array $billetsAutreNom,
        public array $billetsAutreEmail,
        public array $factures,
        public array $facturesAutreNom,
        public array $facturesAutreEmail,
        public array $conferenciers,
        public array $conferenciersAutreNom,
        public array $conferenciersAutreEmail,
        public array $conferenciersLies,
        public array $fiches,
        public array $personnes,
        public array $personnesPartagees,
        public array $comptesGithub,
        public array $comptesGithubPartages,
        public array $conferences,
        public array $evenementsAVenir,
        public array $emails,
        public array $emailsExclus,
        public array $slugs,
        public array $loginsGithub,
    ) {}
}
