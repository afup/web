<?php

declare(strict_types=1);

namespace AppBundle\Association\Entity\Repository;

use AppBundle\Association\Entity\ClicFormation;
use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Doctrine\EntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends EntityRepository<ClicFormation>
 */
final class ClicFormationRepository extends EntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ClicFormation::class);
    }

    public function enregistrer(CompanyMember $entreprise, \DateTimeImmutable $date): void
    {
        $this->save(new ClicFormation($entreprise, $date));
    }

    /**
     * Nombre de clics par entreprise, depuis une date (incluse) ou depuis toujours.
     *
     * @return array<int, int> par id d'entreprise, seulement les entreprises qui ont des clics
     */
    public function countParEntreprise(?\DateTimeImmutable $depuis = null): array
    {
        $queryBuilder = $this->getEntityManager()->getConnection()->createQueryBuilder()
            ->select('id_personne_morale', 'COUNT(*) AS nb')
            ->from('afup_formation_clic')
            ->groupBy('id_personne_morale');

        if ($depuis instanceof \DateTimeImmutable) {
            $queryBuilder->where('date >= :depuis')->setParameter('depuis', $depuis->format('Y-m-d H:i:s'));
        }

        $result = [];
        foreach ($queryBuilder->executeQuery()->fetchAllAssociative() as $row) {
            if (!is_numeric($row['id_personne_morale']) || !is_numeric($row['nb'])) {
                throw new \UnexpectedValueException('Unexpected non-numeric value.');
            }
            $result[(int) $row['id_personne_morale']] = (int) $row['nb'];
        }

        return $result;
    }

    /**
     * Nombre de clics d'une entreprise par mois, du plus récent au plus ancien.
     *
     * @return array<string, int> par mois au format Y-m, seulement les mois qui ont des clics
     */
    public function countParMois(CompanyMember $entreprise): array
    {
        $rows = $this->getEntityManager()->getConnection()->createQueryBuilder()
            ->select("DATE_FORMAT(date, '%Y-%m') AS mois", 'COUNT(*) AS nb')
            ->from('afup_formation_clic')
            ->where('id_personne_morale = :entreprise')
            ->setParameter('entreprise', $entreprise->id)
            ->groupBy('mois')
            ->orderBy('mois', 'DESC')
            ->executeQuery()
            ->fetchAllAssociative();

        $result = [];
        foreach ($rows as $row) {
            if (!is_string($row['mois']) || !is_numeric($row['nb'])) {
                throw new \UnexpectedValueException('Unexpected value.');
            }
            $result[$row['mois']] = (int) $row['nb'];
        }

        return $result;
    }
}
