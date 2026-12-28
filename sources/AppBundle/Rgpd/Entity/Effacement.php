<?php

declare(strict_types=1);

namespace AppBundle\Rgpd\Entity;

use AppBundle\Rgpd\Entity\Repository\EffacementRepository;
use AppBundle\Rgpd\StatutTraitement;
use Doctrine\ORM\Mapping as ORM;

/**
 * Registre des effacements de comptes (article 17 du RGPD).
 *
 * Ne doit contenir ni nom ni email : uniquement des identifiants, des dates, des nombres de lignes
 * et des statuts. Les identifiants de compte restent des données personnelles (pseudonymisées).
 */
#[ORM\Entity(repositoryClass: EffacementRepository::class)]
#[ORM\Table(name: 'afup_rgpd_effacement')]
class Effacement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    #[ORM\Column(name: 'id_personne_physique', nullable: false)]
    public int $idPersonnePhysique;

    #[ORM\Column(name: 'date_demande', type: 'date_immutable', nullable: false)]
    public \DateTimeImmutable $dateDemande;

    #[ORM\Column(name: 'date_effacement', type: 'datetime_immutable', nullable: false)]
    public \DateTimeImmutable $dateEffacement;

    #[ORM\Column(name: 'id_administrateur', nullable: false)]
    public int $idAdministrateur;

    /**
     * - lignes : nombre de lignes traitées par table
     * - mailchimp : statut par liste (valeurs de StatutTraitement)
     * - conferences : statut des photos et de l'index de recherche, vide sans fiche de conférencier
     * - fichesConferencier : ids des fiches anonymisées, qui sont aussi les noms de fichier des photos ; vidé une fois les photos supprimées
     * - aVerifier : nombre de données liées à l'email ou au nom, à traiter à la main
     *
     * @var array{lignes: array<string, int>, mailchimp: array<string, string>, conferences: array<string, string>, fichesConferencier: list<int>, aVerifier: array<string, int>}
     */
    #[ORM\Column(type: 'json', nullable: false)]
    public array $bilan = ['lignes' => [], 'mailchimp' => [], 'conferences' => [], 'fichesConferencier' => [], 'aVerifier' => []];

    /**
     * Listes Mailchimp dont la suppression n'est pas confirmée : à faire à la main.
     *
     * @return list<string>
     */
    public function listesMailchimpATraiter(): array
    {
        return self::aTraiter($this->bilan['mailchimp']);
    }

    /**
     * Nettoyages des conférences non confirmés (constantes de NettoyageConferences) : à faire à la main.
     *
     * @return list<string>
     */
    public function conferencesATraiter(): array
    {
        return self::aTraiter($this->bilan['conferences']);
    }

    /**
     * @param array<string, string> $statuts
     *
     * @return list<string>
     */
    private static function aTraiter(array $statuts): array
    {
        return array_keys(array_filter(
            $statuts,
            static fn(string $statut): bool => $statut !== StatutTraitement::Fait->value,
        ));
    }
}
