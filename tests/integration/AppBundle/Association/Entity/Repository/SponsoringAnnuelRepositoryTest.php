<?php

declare(strict_types=1);

namespace AppBundle\IntegrationTests\Association\Entity\Repository;

use Afup\Tests\Support\IntegrationTestCase;
use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\SponsoringAnnuel;
use AppBundle\Association\Entity\Repository\SponsoringAnnuelRepository;
use AppBundle\Association\Enum\NiveauSponsoring;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

final class SponsoringAnnuelRepositoryTest extends IntegrationTestCase
{
    public function testCurrentSponsoringsContainTheDayBoundsIncluded(): void
    {
        $connection = self::getContainer()->get(Connection::class);
        foreach ([10, 11] as $entrepriseId) {
            $connection->insert('afup_personnes_morales', ['id' => $entrepriseId, 'raison_sociale' => 'Société ' . $entrepriseId, 'adresse' => '']);
        }
        $periodes = [
            1 => [10, '2025-01-01', '2025-12-31'], // passée
            2 => [10, '2026-01-01', '2026-11-30'], // se termine le jour même
            3 => [11, '2026-11-30', '2027-11-29'], // commence le jour même
            4 => [11, '2026-12-01', '2027-11-30'], // future
        ];
        foreach ($periodes as $id => [$entrepriseId, $debut, $fin]) {
            $connection->insert('afup_sponsoring_annuel', [
                'id' => $id, 'id_personne_morale' => $entrepriseId, 'date_debut' => $debut, 'date_fin' => $fin, 'niveau' => NiveauSponsoring::Or->value,
            ]);
        }

        $repository = self::getContainer()->get(SponsoringAnnuelRepository::class);
        $ids = static fn(array $sponsorings): array => array_map(static fn(SponsoringAnnuel $sponsoring): int => $sponsoring->id, $sponsorings);
        $jour = new \DateTimeImmutable('2026-11-30 18:00');

        $enCours = $ids($repository->findEnCours($jour));
        sort($enCours);
        self::assertSame([2, 3], $enCours);

        $entreprise = self::getContainer()->get(EntityManagerInterface::class)->find(CompanyMember::class, 10);
        self::assertInstanceOf(CompanyMember::class, $entreprise);
        self::assertSame([2], $ids($repository->findEnCours($jour, $entreprise)));
        self::assertSame([2, 1], $ids($repository->findByEntreprise($entreprise)));
    }
}
