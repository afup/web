<?php

declare(strict_types=1);

namespace AppBundle\Tests\Association\CompanyMembership;

use AppBundle\Association\CompanyMembership\AnnuaireEntreprises;
use AppBundle\Association\CompanyMembership\AnnuaireSection;
use AppBundle\Association\CompanyMembership\FiltreAnnuaire;
use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\SponsoringAnnuel;
use AppBundle\Association\Entity\TagFormation;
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

    public function testSponsorsAreSortedByLevelWithoutTheOtherCompanies(): void
    {
        $entreprises = array_map(self::entreprise(...), range(1, 6));
        [$bronze, $or1, $chocolat, $argent, $or2] = $entreprises;
        $niveaux = NiveauxSponsoringEnCours::fromSponsorings([
            self::sponsoring($bronze, NiveauSponsoring::Bronze),
            self::sponsoring($or1, NiveauSponsoring::Or),
            self::sponsoring($chocolat, NiveauSponsoring::Chocolat),
            self::sponsoring($argent, NiveauSponsoring::Argent),
            self::sponsoring($or2, NiveauSponsoring::Or),
        ]);

        $annuaire = AnnuaireEntreprises::organiser($entreprises, $niveaux, new \DateTimeImmutable('2026-11-30'));
        $sponsors = $annuaire->getSponsors();

        self::assertCount(4, $sponsors);
        // Les deux sponsors Or dans l'ordre du jour, le même que dans l'annuaire.
        self::assertSame($annuaire->sections[0]->entreprises, array_slice($sponsors, 0, 2));
        self::assertSame([$argent, $bronze], array_slice($sponsors, 2));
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

    public function testTheTrainingFilterKeepsTheSectionsAndTheDailyOrder(): void
    {
        $php = new TagFormation('Langage PHP');
        $tests = new TagFormation('Qualité & tests');
        $entreprises = array_map(self::entreprise(...), range(1, 20));
        foreach ($entreprises as $entreprise) {
            if ($entreprise->id % 2 === 0) {
                self::proposerDesFormations($entreprise, $entreprise->id % 4 === 0 ? [$php, $tests] : [$php]);
            }
        }
        $or = $entreprises[3];
        $niveaux = NiveauxSponsoringEnCours::fromSponsorings([self::sponsoring($or, NiveauSponsoring::Or)]);
        $jour = new \DateTimeImmutable('2026-12-08');
        $ids = static fn(AnnuaireSection $section): array => array_map(static fn(CompanyMember $entreprise): int => $entreprise->id, $section->entreprises);

        $complet = AnnuaireEntreprises::organiser($entreprises, $niveaux, $jour);
        $formations = AnnuaireEntreprises::organiser($entreprises, $niveaux, $jour, new FiltreAnnuaire(true));
        $domaine = AnnuaireEntreprises::organiser($entreprises, $niveaux, $jour, new FiltreAnnuaire(true, 'qualite-tests'));

        self::assertFalse($complet->filtre->formations);
        self::assertTrue($complet->formationsDisponibles);
        self::assertSame([$php, $tests], $complet->domainesFormation);

        self::assertSame(NiveauSponsoring::Or, $formations->sections[0]->niveau);
        self::assertSame([4], $ids($formations->sections[0]));
        // Mêmes entreprises restantes, dans le même ordre que l'annuaire complet.
        $attendu = array_values(array_filter($ids($complet->sections[1]), static fn(int $id): bool => $id % 2 === 0));
        self::assertSame($attendu, $ids($formations->sections[1]));
        self::assertSame(
            array_values(array_filter($attendu, static fn(int $id): bool => $id % 4 === 0)),
            $ids($domaine->sections[1]),
        );
        self::assertSame('qualite-tests', $domaine->filtre->domaine);
    }

    public function testAnUnknownDomainIsIgnored(): void
    {
        $entreprise = self::entreprise(1);
        self::proposerDesFormations($entreprise, [new TagFormation('Sécurité')]);

        $annuaire = AnnuaireEntreprises::organiser(
            [$entreprise, self::entreprise(2)],
            NiveauxSponsoringEnCours::fromSponsorings([]),
            new \DateTimeImmutable('2026-12-08'),
            new FiltreAnnuaire(true, 'domaine-supprime'),
        );

        self::assertEquals(new FiltreAnnuaire(true), $annuaire->filtre);
        self::assertSame([$entreprise], $annuaire->sections[0]->entreprises);
    }

    public function testWithoutCompaniesOfferingTrainingTheFilterIsHiddenAndIgnored(): void
    {
        $annuaire = AnnuaireEntreprises::organiser(
            [self::entreprise(1), self::entreprise(2)],
            NiveauxSponsoringEnCours::fromSponsorings([]),
            new \DateTimeImmutable('2026-12-08'),
            new FiltreAnnuaire(true),
        );

        self::assertFalse($annuaire->formationsDisponibles);
        self::assertFalse($annuaire->filtre->formations);
        self::assertSame([], $annuaire->domainesFormation);
        self::assertCount(2, $annuaire->sections[0]->entreprises);
    }

    public function testACompanyWithAUrlButNoDomainDoesNotOfferTraining(): void
    {
        $sansDomaine = self::entreprise(1);
        $sansDomaine->formationsUrl = 'https://example.com/formations';

        $annuaire = AnnuaireEntreprises::organiser(
            [$sansDomaine, self::entreprise(2)],
            NiveauxSponsoringEnCours::fromSponsorings([]),
            new \DateTimeImmutable('2026-12-08'),
            new FiltreAnnuaire(true),
        );

        self::assertFalse($annuaire->formationsDisponibles);
        self::assertCount(2, $annuaire->sections[0]->entreprises);

        $avecDomaine = self::entreprise(3);
        self::proposerDesFormations($avecDomaine, [new TagFormation('Sécurité')]);
        $annuaire = AnnuaireEntreprises::organiser(
            [$sansDomaine, $avecDomaine],
            NiveauxSponsoringEnCours::fromSponsorings([]),
            new \DateTimeImmutable('2026-12-08'),
            new FiltreAnnuaire(true),
        );

        self::assertTrue($annuaire->formationsDisponibles);
        self::assertSame([$avecDomaine], $annuaire->sections[0]->entreprises);
    }

    private static function entreprise(int $id): CompanyMember
    {
        $entreprise = new CompanyMember();
        $entreprise->id = $id;

        return $entreprise;
    }

    /**
     * @param list<TagFormation> $tags
     */
    private static function proposerDesFormations(CompanyMember $entreprise, array $tags): void
    {
        $entreprise->formationsUrl = 'https://example.com/formations';
        $entreprise->setTagsFormation($tags);
    }

    private static function sponsoring(CompanyMember $entreprise, NiveauSponsoring $niveau): SponsoringAnnuel
    {
        return new SponsoringAnnuel($entreprise, $niveau, new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31'));
    }
}
