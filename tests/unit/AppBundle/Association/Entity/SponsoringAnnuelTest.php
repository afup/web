<?php

declare(strict_types=1);

namespace AppBundle\Tests\Association\Entity;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\SponsoringAnnuel;
use AppBundle\Association\Entity\SponsoringAnnuelAvantage;
use AppBundle\Association\Enum\AvantageSponsoring;
use AppBundle\Association\Enum\NiveauSponsoring;
use AppBundle\Association\Enum\RappelRenouvellement;
use AppBundle\Association\SponsoringAnnuel\SponsoringAnnuelAvantageGroup;
use PHPUnit\Framework\TestCase;

final class SponsoringAnnuelTest extends TestCase
{
    public function testCreationFreezesTheGridOfTheLevel(): void
    {
        $avantages = $this->sponsoring(NiveauSponsoring::Chocolat)->getAvantages();

        self::assertSame(
            [
                ['adhesion_entreprise', 3],
                ['presence_annuaire', 1],
                ['annonce_signature', 1],
                ['logo_slides_meetup', 1],
                ['page_sponsors', 1],
                ['barometre_recapitulatif', 1],
                ['presence_evenements', 1],
            ],
            array_map(static fn(SponsoringAnnuelAvantage $avantage): array => [$avantage->code, $avantage->getQuantitePrevue()], $avantages),
        );
        self::assertSame(AvantageSponsoring::AdhesionEntreprise->label(), $avantages[0]->libelle);
        self::assertSame(0, $avantages[0]->getQuantiteUtilisee());
    }

    public function testBenefitsAreGroupedByCategoryInGridOrder(): void
    {
        $groups = $this->sponsoring(NiveauSponsoring::Chocolat)->getAvantagesParRubrique();

        self::assertSame(
            ['Adhésion', 'Visibilité du logo', 'Programmes AFUP', 'Évènements'],
            array_map(static fn(SponsoringAnnuelAvantageGroup $group): string => $group->rubrique, $groups),
        );
        self::assertCount(3, $groups[1]->avantages);
    }

    public function testIncludedBenefitsDependOnTheLevelAndAreNotTracked(): void
    {
        $chocolat = $this->sponsoring(NiveauSponsoring::Chocolat);
        $bronze = $this->sponsoring(NiveauSponsoring::Bronze);

        self::assertSame(['logo_slides_meetup', 'barometre_recapitulatif'], self::codes($chocolat->getAvantagesInclus()));
        // Le logo en bas des mailings n'est inclus qu'à partir de Bronze.
        self::assertContains('logo_mailings', self::codes($bronze->getAvantagesInclus()));

        self::assertSame(['adhesion_entreprise', 'presence_annuaire', 'annonce_signature', 'page_sponsors', 'presence_evenements'], self::codes($chocolat->getAvantagesASuivre()));
        // La présence dans l'annuaire suit le profil public : rien à saisir en admin.
        self::assertSame(['adhesion_entreprise', 'annonce_signature', 'page_sponsors', 'presence_evenements'], self::codes($chocolat->getAvantagesASaisir()));
        self::assertSame(
            ['Adhésion', 'Visibilité du logo', 'Évènements'],
            array_map(static fn(SponsoringAnnuelAvantageGroup $group): string => $group->rubrique, $chocolat->getAvantagesASuivreParRubrique()),
        );
    }

    public function testChangingLevelFollowsTheNewGridAndKeepsUsageOfRemainingBenefits(): void
    {
        $sponsoring = $this->sponsoring(NiveauSponsoring::Or);
        self::avantage($sponsoring, AvantageSponsoring::NotreSponsorPresente)->enregistrerUtilisation(3);
        self::avantage($sponsoring, AvantageSponsoring::BetaTest)->enregistrerUtilisation(1);

        $sponsoring->changerNiveau(NiveauSponsoring::Argent);

        $notreSponsorPresente = self::avantage($sponsoring, AvantageSponsoring::NotreSponsorPresente);
        self::assertSame(2, $notreSponsorPresente->getQuantitePrevue());
        self::assertSame(3, $notreSponsorPresente->getQuantiteUtilisee());
        // Le bêta-test n'est plus prévu en Argent : il est retiré avec son utilisation.
        self::assertNotContains('beta_test', self::codes($sponsoring->getAvantages()));
        self::assertSame(self::codes($this->sponsoring(NiveauSponsoring::Argent)->getAvantages()), self::codes($sponsoring->getAvantages()));

        $sponsoring->changerNiveau(NiveauSponsoring::Or);
        self::assertSame(0, self::avantage($sponsoring, AvantageSponsoring::BetaTest)->getQuantiteUtilisee());
    }

    public function testAnIncludedBenefitIsDoneWithoutRecordedUsage(): void
    {
        self::assertTrue(self::avantage($this->sponsoring(NiveauSponsoring::Chocolat), AvantageSponsoring::LogoSlidesMeetup)->isRealise());
    }

    public function testDirectoryPresenceIsDoneOnceThePublicProfileIsComplete(): void
    {
        $sponsoring = $this->sponsoring(NiveauSponsoring::Chocolat);
        $annuaire = self::avantage($sponsoring, AvantageSponsoring::PresenceAnnuaire);
        self::assertFalse($annuaire->isRealise());

        $sponsoring->entreprise->logoUrl = 'logo.png';
        $sponsoring->entreprise->description = 'Une description';
        self::assertFalse($annuaire->isRealise());

        $sponsoring->entreprise->publicProfileEnabled = true;
        self::assertTrue($annuaire->isRealise());
    }

    public function testBenefitIsDoneOncePlannedQuantityIsReached(): void
    {
        $avantage = self::avantage($this->sponsoring(NiveauSponsoring::Or), AvantageSponsoring::NotreSponsorPresente);

        $avantage->enregistrerUtilisation(3);
        self::assertFalse($avantage->isRealise());
        $avantage->enregistrerUtilisation(4);
        self::assertTrue($avantage->isRealise());
    }

    public function testEachRenewalReminderIsMarkedSentOnItsOwn(): void
    {
        $sponsoring = $this->sponsoring(NiveauSponsoring::Or);
        self::assertFalse($sponsoring->isRappelEnvoye(RappelRenouvellement::J45));

        $sponsoring->marquerRappelEnvoye(RappelRenouvellement::J45, new \DateTimeImmutable('2026-11-16'));

        self::assertTrue($sponsoring->isRappelEnvoye(RappelRenouvellement::J45));
        self::assertFalse($sponsoring->isRappelEnvoye(RappelRenouvellement::J20));
    }

    public function testPercentIsCappedAndRounded(): void
    {
        $sponsoring = $this->sponsoring(NiveauSponsoring::Or);
        $notreSponsorPresente = self::avantage($sponsoring, AvantageSponsoring::NotreSponsorPresente);
        $adhesion = self::avantage($sponsoring, AvantageSponsoring::AdhesionEntreprise);

        $notreSponsorPresente->enregistrerUtilisation(1);
        self::assertSame(25, $notreSponsorPresente->getPourcentage());
        $adhesion->enregistrerUtilisation(3);
        self::assertSame(33, $adhesion->getPourcentage());
        $notreSponsorPresente->enregistrerUtilisation(5);
        self::assertSame(100, $notreSponsorPresente->getPourcentage());
    }

    private function sponsoring(NiveauSponsoring $niveau): SponsoringAnnuel
    {
        return new SponsoringAnnuel(new CompanyMember(), $niveau, new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31'));
    }

    private static function avantage(SponsoringAnnuel $sponsoring, AvantageSponsoring $avantage): SponsoringAnnuelAvantage
    {
        foreach ($sponsoring->getAvantages() as $avantageSponsoring) {
            if ($avantageSponsoring->code === $avantage->value) {
                return $avantageSponsoring;
            }
        }

        self::fail(sprintf('%s non prévu', $avantage->value));
    }

    /**
     * @param list<SponsoringAnnuelAvantage> $avantages
     *
     * @return list<string>
     */
    private static function codes(array $avantages): array
    {
        return array_map(static fn(SponsoringAnnuelAvantage $avantage): string => $avantage->code, $avantages);
    }
}
