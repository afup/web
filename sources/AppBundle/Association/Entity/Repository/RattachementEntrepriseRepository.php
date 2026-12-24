<?php

declare(strict_types=1);

namespace AppBundle\Association\Entity\Repository;

use AppBundle\Association\Entity\RattachementEntreprise;
use AppBundle\Doctrine\EntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends EntityRepository<RattachementEntreprise>
 */
class RattachementEntrepriseRepository extends EntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RattachementEntreprise::class);
    }

    public function findCurrent(int $userId): ?RattachementEntreprise
    {
        return $this->findOneBy(['userId' => $userId, 'dateFin' => null]);
    }

    public function deleteByUserId(int $userId): void
    {
        $this->createQueryBuilder('r')
            ->delete()
            ->where('r.userId = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->execute();
    }

    public function deleteByCompanyId(int $companyId): void
    {
        $this->createQueryBuilder('r')
            ->delete()
            ->where('r.companyId = :companyId')
            ->setParameter('companyId', $companyId)
            ->getQuery()
            ->execute();
    }
}
