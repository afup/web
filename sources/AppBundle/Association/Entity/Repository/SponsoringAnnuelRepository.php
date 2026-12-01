<?php

declare(strict_types=1);

namespace AppBundle\Association\Entity\Repository;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\SponsoringAnnuel;
use AppBundle\Doctrine\EntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends EntityRepository<SponsoringAnnuel>
 */
final class SponsoringAnnuelRepository extends EntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SponsoringAnnuel::class);
    }

    /**
     * @return list<SponsoringAnnuel> du plus récent au plus ancien
     */
    public function findByEntreprise(CompanyMember $entreprise): array
    {
        /** @var list<SponsoringAnnuel> */
        return $this->findBy(['entreprise' => $entreprise], ['dateDebut' => 'DESC', 'id' => 'DESC']);
    }

    /**
     * Sponsorings dont la période contient le jour donné, bornes incluses : de toutes les entreprises, ou d'une seule.
     *
     * @return list<SponsoringAnnuel>
     */
    public function findEnCours(\DateTimeImmutable $jour, ?CompanyMember $entreprise = null): array
    {
        $queryBuilder = $this->createQueryBuilder('s')
            ->where('s.dateDebut <= :jour')
            ->andWhere('s.dateFin >= :jour')
            ->setParameter('jour', $jour->format('Y-m-d'));

        if ($entreprise instanceof CompanyMember) {
            $queryBuilder->andWhere('s.entreprise = :entreprise')->setParameter('entreprise', $entreprise);
        }

        /** @var list<SponsoringAnnuel> */
        return $queryBuilder->getQuery()->getResult();
    }
}
