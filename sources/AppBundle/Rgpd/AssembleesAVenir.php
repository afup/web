<?php

declare(strict_types=1);

namespace AppBundle\Rgpd;

use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Retire une personne des assemblées générales à venir : elle compterait comme présente, et les voix des
 * membres qui lui ont donné leur pouvoir seraient perdues. Les assemblées passées ne changent pas.
 */
final readonly class AssembleesAVenir
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock,
    ) {}

    /**
     * @return array<int, string> Nom par id des membres qui ont donné leur pouvoir à la personne
     */
    public function pouvoirsRecus(int $idCompte): array
    {
        /** @var array<int, string> $membres */
        $membres = $this->entityManager->getConnection()->fetchAllKeyValue(
            "SELECT DISTINCT membre.id, CONCAT(membre.prenom, ' ', membre.nom)
            FROM afup_presences_assemblee_generale presence
            INNER JOIN afup_personnes_physiques membre ON membre.id = presence.id_personne_physique
            WHERE presence.id_personne_avec_pouvoir = :id AND presence.id_personne_physique <> :id AND presence.date >= :aujourdhui
            ORDER BY membre.id",
            ['id' => $idCompte, 'aujourdhui' => $this->aujourdhui()],
        );

        return $membres;
    }

    /**
     * @return int Nombre de présences supprimées
     */
    public function retirer(int $idCompte): int
    {
        $connection = $this->entityManager->getConnection();
        $parametres = ['id' => $idCompte, 'aujourdhui' => $this->aujourdhui()];

        $presences = (int) $connection->executeStatement(
            'DELETE FROM afup_presences_assemblee_generale WHERE id_personne_physique = :id AND date >= :aujourdhui',
            $parametres,
        );
        $connection->executeStatement(
            'UPDATE afup_presences_assemblee_generale SET id_personne_avec_pouvoir = 0
            WHERE id_personne_avec_pouvoir = :id AND date >= :aujourdhui',
            $parametres,
        );

        return $presences;
    }

    /**
     * La date d'une assemblée est enregistrée sans heure : celle du jour n'est pas encore passée.
     */
    private function aujourdhui(): int
    {
        return $this->clock->now()->setTime(0, 0)->getTimestamp();
    }
}
