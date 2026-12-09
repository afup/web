<?php

declare(strict_types=1);

namespace AppBundle\Tests\Association\Enum;

use AppBundle\Association\Enum\AvantageSponsoring;
use AppBundle\Association\Enum\NiveauSponsoring;
use AppBundle\Association\SponsoringAnnuel\AvantagePrevu;
use PHPUnit\Framework\TestCase;

final class NiveauSponsoringTest extends TestCase
{
    /**
     * Chaque niveau reprend tous les avantages du niveau inférieur, avec au moins la même quantité.
     */
    public function testEachLevelIncludesTheBenefitsOfTheLevelBelow(): void
    {
        $niveaux = NiveauSponsoring::cases();
        for ($i = 0; $i < \count($niveaux) - 1; ++$i) {
            foreach (AvantageSponsoring::cases() as $avantage) {
                self::assertGreaterThanOrEqual(
                    $avantage->getQuantitePrevue($niveaux[$i + 1]),
                    $avantage->getQuantitePrevue($niveaux[$i]),
                    sprintf('%s : %s', $niveaux[$i]->label(), $avantage->label()),
                );
            }
        }
    }

    public function testEveryBenefitIsIncludedAtGoldLevel(): void
    {
        self::assertCount(\count(AvantageSponsoring::cases()), NiveauSponsoring::Or->getAvantagesPrevus());
    }

    public function testUncountableBenefitsAreIncludedOnceOrNot(): void
    {
        foreach (AvantageSponsoring::cases() as $avantage) {
            if ($avantage->isQuantifiable()) {
                continue;
            }
            foreach (NiveauSponsoring::cases() as $niveau) {
                self::assertContains($avantage->getQuantitePrevue($niveau), [0, 1], $avantage->label());
            }
        }
    }

    public function testAllowancesListOnlyIncludedBenefits(): void
    {
        self::assertNotContains(
            0,
            array_map(static fn(AvantagePrevu $avantagePrevu): int => $avantagePrevu->quantite, NiveauSponsoring::Chocolat->getAvantagesPrevus()),
        );
    }

    public function testIncludedBenefitsAreNeverCounted(): void
    {
        foreach (AvantageSponsoring::cases() as $avantage) {
            self::assertFalse($avantage->isInclusDOffice() && $avantage->isQuantifiable(), $avantage->label());
            self::assertFalse($avantage->isSuiviParProfilPublic() && ($avantage->isInclusDOffice() || $avantage->isQuantifiable()), $avantage->label());
        }
    }
}
