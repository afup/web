<?php

declare(strict_types=1);

namespace AppBundle\Tests\Association\SponsoringAnnuel;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\SponsoringAnnuel;
use AppBundle\Association\Enum\NiveauSponsoring;
use AppBundle\Association\Enum\RappelRenouvellement;
use AppBundle\Association\SponsoringAnnuel\SuiviSponsoring;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SuiviSponsoringTest extends TestCase
{
    public function testSplitsCurrentUpcomingAndPastSponsoringsWithInclusiveBounds(): void
    {
        $aVenir = $this->sponsoring('2027-01-01', '2027-12-31');
        $finAujourdhui = $this->sponsoring('2026-01-01', '2026-06-15');
        $debutAujourdhui = $this->sponsoring('2026-06-15', '2026-12-31');
        $passes = $this->sponsoring('2025-01-01', '2025-12-31');

        $suivi = SuiviSponsoring::fromSponsorings(
            [$aVenir, $debutAujourdhui, $finAujourdhui, $passes],
            new \DateTimeImmutable('2026-06-15 18:30'),
        );

        self::assertSame([$debutAujourdhui, $finAujourdhui], $suivi->enCours);
        self::assertSame([$aVenir], $suivi->aVenir);
        self::assertSame([$passes], $suivi->passes);
        self::assertFalse($suivi->isVide());
    }

    public function testUpcomingSponsoringsAreListedFromTheNearest(): void
    {
        $plusTard = $this->sponsoring('2028-01-01', '2028-12-31');
        $plusTot = $this->sponsoring('2027-01-01', '2027-12-31');

        $suivi = SuiviSponsoring::fromSponsorings([$plusTard, $plusTot], new \DateTimeImmutable('2026-06-15'));

        self::assertSame([$plusTot, $plusTard], $suivi->aVenir);
    }

    public function testIsEmptyWithoutSponsoring(): void
    {
        self::assertTrue(SuiviSponsoring::fromSponsorings([], new \DateTimeImmutable('2026-06-15'))->isVide());
    }

    public function testRemainingDaysCountTodayAndTheLastDay(): void
    {
        $sponsoring = $this->sponsoring('2026-01-01', '2026-06-17');

        self::assertSame(3, SuiviSponsoring::fromSponsorings([$sponsoring], new \DateTimeImmutable('2026-06-15 23:59'))->getJoursRestants($sponsoring));
        self::assertSame(1, SuiviSponsoring::fromSponsorings([$sponsoring], new \DateTimeImmutable('2026-06-17'))->getJoursRestants($sponsoring));
    }

    #[DataProvider('renewalCases')]
    public function testRenewalReminderGetsMoreUrgentAsTheEndApproaches(string $dateFin, ?RappelRenouvellement $expected): void
    {
        $sponsoring = $this->sponsoring('2026-01-01', $dateFin);

        $suivi = SuiviSponsoring::fromSponsorings([$sponsoring], new \DateTimeImmutable('2026-06-15 18:00'));

        self::assertSame($expected, $suivi->getRappelRenouvellement($sponsoring));
    }

    /**
     * @return iterable<string, array{string, ?RappelRenouvellement}>
     */
    public static function renewalCases(): iterable
    {
        yield '46 jours restants' => ['2026-07-30', null];
        yield '45 jours restants' => ['2026-07-29', RappelRenouvellement::J45];
        yield '21 jours restants' => ['2026-07-05', RappelRenouvellement::J45];
        yield '20 jours restants' => ['2026-07-04', RappelRenouvellement::J20];
        yield 'dernier jour, 1 jour restant' => ['2026-06-15', RappelRenouvellement::J20];
        yield 'terminé la veille' => ['2026-06-14', null];
    }

    public function testRenewalIsNotDueWhenTheNextSponsoringIsAlreadyPlanned(): void
    {
        $enCours = $this->sponsoring('2026-01-01', '2026-06-30');
        $suivant = $this->sponsoring('2026-07-01', '2027-06-30');

        $suivi = SuiviSponsoring::fromSponsorings([$suivant, $enCours], new \DateTimeImmutable('2026-06-15'));

        self::assertNull($suivi->getRappelRenouvellement($enCours));
    }

    private function sponsoring(string $dateDebut, string $dateFin): SponsoringAnnuel
    {
        return new SponsoringAnnuel(new CompanyMember(), NiveauSponsoring::Or, new \DateTimeImmutable($dateDebut), new \DateTimeImmutable($dateFin));
    }
}
