<?php

declare(strict_types=1);

namespace AppBundle\Event\Entity\Repository;

use AppBundle\Antennes\Entity\Antenne;
use AppBundle\Doctrine\EntityRepository;
use AppBundle\Event\Entity\Meetup;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Clock\ClockAwareTrait;

/**
 * @extends EntityRepository<Meetup>
 */
final class MeetupRepository extends EntityRepository
{
    use ClockAwareTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Meetup::class);
    }

    public function findNextForAntenne(Antenne $antenne): ?Meetup
    {
        /** @var Meetup|null $meetup */
        $meetup = ($qb = $this->createQueryBuilder('m'))
            ->where($qb->expr()->eq('m.codeAntenne', ':codeAntenne'))
            ->setParameter('codeAntenne', $antenne->code)
            ->andWhere($qb->expr()->gt('m.date', ':after'))
            ->setParameter('after', $this->now()->modify('midnight'))
            ->orderBy('m.date', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $meetup;
    }

    /**
     * @return array<Meetup>
     */
    public function findAllForAntenne(Antenne $antenne): array
    {
        return ($qb = $this->createQueryBuilder('m'))
            ->where($qb->expr()->eq('m.codeAntenne', ':codeAntenne'))
            ->setParameter('codeAntenne', $antenne->code)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<Meetup>
     */
    public function findNextEvents(int $quantity): array
    {
        $qb = $this->createQueryBuilder('m');

        return $qb
            ->where($qb->expr()->gte('m.date', ':now'))
            ->setParameter('now', $this->now())
            ->orderBy('m.date', 'ASC')
            ->setMaxResults($quantity)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<Meetup>
     */
    public function findUpcomingNotNotifiedOnSlack(): array
    {
        $qb = $this->createQueryBuilder('m');

        return $qb
            ->where($qb->expr()->gte('m.date', ':now'))
            ->setParameter('now', $this->now())
            ->andWhere($qb->expr()->isNull('m.slackNotifiedAt'))
            ->orderBy('m.date', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
