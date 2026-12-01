<?php

declare(strict_types=1);

namespace AppBundle\Tests\Association\CompanyMembership;

use AppBundle\Association\CompanyMembership\AnnuaireEntreprises;
use AppBundle\Association\CompanyMembership\AnnuaireSection;
use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\SponsoringAnnuel;
use AppBundle\Association\Enum\NiveauSponsoring;
use AppBundle\Association\SponsoringAnnuel\NiveauxSponsoringEnCours;
use PHPUnit\Framework\TestCase;

final class AnnuaireEntreprisesTest extends TestCase
{
    public function testSponsorsComeFirstFromTheHighestLevelAndEmptySectionsAreSkipped(): void
    {
        [$or, $bronze, $adherente] = [self::entreprise(1), self::entreprise(2), self::entreprise(3)];
        $niveaux = NiveauxSponsoringEnCours::fromSponsorings([
            self::sponsoring($bronze, NiveauSponsoring::Bronze),
            self::sponsoring($or, NiveauSponsoring::Or),
        ]);

        $annuaire = AnnuaireEntreprises::organiser([$adherente, $bronze, $or], $niveaux, new \DateTimeImmutable('2026-11-30'));

        self::assertEquals(
            [
                new AnnuaireSection(NiveauSponsoring::Or, [$or]),
                new AnnuaireSection(NiveauSponsoring::Bronze, [$bronze]),
                new AnnuaireSection(null, [$adherente]),
            ],
            $annuaire->sections,
        );
    }

    public function testChocolateSponsorsAreListedWithTheOtherCompanies(): void
    {
        [$chocolat, $adherente] = [self::entreprise(1), self::entreprise(2)];
        $niveaux = NiveauxSponsoringEnCours::fromSponsorings([self::sponsoring($chocolat, NiveauSponsoring::Chocolat)]);

        $annuaire = AnnuaireEntreprises::organiser([$adherente, $chocolat], $niveaux, new \DateTimeImmutable('2026-11-30'));

        self::assertCount(1, $annuaire->sections);
        self::assertNull($annuaire->sections[0]->niveau);
        self::assertCount(2, $annuaire->sections[0]->entreprises);
    }

    public function testWithoutSponsorsThereIsASingleSection(): void
    {
        $annuaire = AnnuaireEntreprises::organiser([self::entreprise(1)], NiveauxSponsoringEnCours::fromSponsorings([]), new \DateTimeImmutable('2026-11-30'));

        self::assertCount(1, $annuaire->sections);
        self::assertNull($annuaire->sections[0]->niveau);
    }

    public function testTheOrderIsTheSameAllDayLongAndChangesTheNextDay(): void
    {
        $entreprises = array_map(self::entreprise(...), range(1, 20));
        $ordre = static fn(string $jour): array => array_map(
            static fn(CompanyMember $entreprise): int => $entreprise->id,
            AnnuaireEntreprises::organiser($entreprises, NiveauxSponsoringEnCours::fromSponsorings([]), new \DateTimeImmutable($jour))->sections[0]->entreprises,
        );

        // Indépendant de l'heure et de l'ordre de lecture.
        self::assertSame($ordre('2026-11-30 08:00'), $ordre('2026-11-30 23:59'));
        self::assertSame(
            $ordre('2026-11-30'),
            array_map(
                static fn(CompanyMember $entreprise): int => $entreprise->id,
                AnnuaireEntreprises::organiser(array_reverse($entreprises), NiveauxSponsoringEnCours::fromSponsorings([]), new \DateTimeImmutable('2026-11-30'))->sections[0]->entreprises,
            ),
        );
        self::assertNotSame($ordre('2026-11-30'), $ordre('2026-12-01'));
        self::assertNotSame(range(1, 20), $ordre('2026-11-30'));
    }

    public function testTheHighestLevelWinsWhenTwoCurrentSponsoringsOverlap(): void
    {
        $entreprise = self::entreprise(1);

        $niveaux = NiveauxSponsoringEnCours::fromSponsorings([
            self::sponsoring($entreprise, NiveauSponsoring::Argent),
            self::sponsoring($entreprise, NiveauSponsoring::Or),
            self::sponsoring($entreprise, NiveauSponsoring::Bronze),
        ]);

        self::assertSame(NiveauSponsoring::Or, $niveaux->getNiveau($entreprise));
        self::assertNull($niveaux->getNiveau(self::entreprise(2)));
    }

    private static function entreprise(int $id): CompanyMember
    {
        $entreprise = new CompanyMember();
        $entreprise->id = $id;

        return $entreprise;
    }

    private static function sponsoring(CompanyMember $entreprise, NiveauSponsoring $niveau): SponsoringAnnuel
    {
        return new SponsoringAnnuel($entreprise, $niveau, new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31'));
    }
}
