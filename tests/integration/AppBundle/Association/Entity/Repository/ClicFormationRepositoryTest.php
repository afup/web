<?php

declare(strict_types=1);

namespace AppBundle\IntegrationTests\Association\Entity\Repository;

use Afup\Tests\Support\IntegrationTestCase;
use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\Repository\ClicFormationRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

final class ClicFormationRepositoryTest extends IntegrationTestCase
{
    public function testClicksAreCountedPerCompanyAndPerMonth(): void
    {
        $connection = self::getContainer()->get(Connection::class);
        foreach ([10, 11] as $entrepriseId) {
            $connection->insert('afup_personnes_morales', ['id' => $entrepriseId, 'raison_sociale' => 'Société ' . $entrepriseId, 'adresse' => '']);
        }
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entreprise = $entityManager->find(CompanyMember::class, 10);
        $autre = $entityManager->find(CompanyMember::class, 11);
        self::assertInstanceOf(CompanyMember::class, $entreprise);
        self::assertInstanceOf(CompanyMember::class, $autre);

        $repository = self::getContainer()->get(ClicFormationRepository::class);
        $repository->enregistrer($entreprise, new \DateTimeImmutable('2026-10-31 23:59:59'));
        $repository->enregistrer($entreprise, new \DateTimeImmutable('2026-11-01 00:00:00'));
        $repository->enregistrer($entreprise, new \DateTimeImmutable('2026-11-15 12:00:00'));
        $repository->enregistrer($autre, new \DateTimeImmutable('2026-12-01 08:00:00'));

        self::assertEquals([10 => 3, 11 => 1], $repository->countParEntreprise());
        self::assertEquals([10 => 2, 11 => 1], $repository->countParEntreprise(new \DateTimeImmutable('2026-11-01 00:00:00')));
        self::assertSame(['2026-11' => 2, '2026-10' => 1], $repository->countParMois($entreprise));
    }
}
