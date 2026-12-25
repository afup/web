<?php

declare(strict_types=1);

namespace AppBundle\Tests\Association\Entity;

use AppBundle\Association\CompanyMembership\SubscriptionManagement;
use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\CompanyMemberInvitation;
use AppBundle\Association\Entity\TagFormation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CompanyMemberTest extends TestCase
{
    #[DataProvider('companies')]
    public function testMembershipFee(?int $maxMembers, float $expectedAmount): void
    {
        $companyMember = new CompanyMember();
        $companyMember->maxMembers = $maxMembers;

        self::assertEquals($expectedAmount, $companyMember->getMembershipFee());
    }

    /**
     * @return array<string, array{?int, float}>
     */
    public static function companies(): array
    {
        return [
            'null' => [null, SubscriptionManagement::AFUP_COTISATION_PERSONNE_MORALE],
            'zero' => [0, SubscriptionManagement::AFUP_COTISATION_PERSONNE_MORALE],
            'under' => [2, SubscriptionManagement::AFUP_COTISATION_PERSONNE_MORALE],
            'equal' => [3, SubscriptionManagement::AFUP_COTISATION_PERSONNE_MORALE],
            'just over' => [4, 2 * SubscriptionManagement::AFUP_COTISATION_PERSONNE_MORALE],
            'over' => [6, 2 * SubscriptionManagement::AFUP_COTISATION_PERSONNE_MORALE],
        ];
    }

    public function testHasUpToDateMembershipFee(): void
    {
        $now = new \DateTimeImmutable('2026-06-15 12:00:00');
        $companyMember = new CompanyMember();

        self::assertFalse($companyMember->hasUpToDateMembershipFee($now), 'sans cotisation');

        $companyMember->lastSubscription = $now->modify('+1 day');
        self::assertTrue($companyMember->hasUpToDateMembershipFee($now));

        $companyMember->lastSubscription = $now->modify('-1 day');
        self::assertFalse($companyMember->hasUpToDateMembershipFee($now));
    }

    #[DataProvider('publicProfileDisplayability')]
    public function testIsPublicProfileDisplayable(?bool $enabled, ?string $logoUrl, ?string $lastSubscription, bool $expected): void
    {
        $now = new \DateTimeImmutable('2026-06-15 12:00:00');
        $companyMember = new CompanyMember();
        $companyMember->publicProfileEnabled = $enabled;
        $companyMember->logoUrl = $logoUrl;
        $companyMember->lastSubscription = null !== $lastSubscription ? $now->modify($lastSubscription) : null;

        self::assertSame($expected, $companyMember->isPublicProfileDisplayable($now));
    }

    /**
     * @return array<string, array{?bool, ?string, ?string, bool}>
     */
    public static function publicProfileDisplayability(): array
    {
        return [
            'complet' => [true, '1.png', '+1 day', true],
            'logo null' => [true, null, '+1 day', false],
            'logo vide' => [true, '', '+1 day', false],
            'profil désactivé' => [false, '1.png', '+1 day', false],
            'cotisation expirée' => [true, '1.png', '-1 day', false],
            'sans cotisation' => [true, '1.png', null, false],
        ];
    }

    public function testFormattedRelatedAfupOffices(): void
    {
        $companyMember = new CompanyMember();
        self::assertSame([], $companyMember->getFormattedRelatedAfupOffices());

        $companyMember->setFormattedRelatedAfupOffices(['lyon', 'bordeaux']);
        self::assertSame('bordeaux,lyon', $companyMember->relatedAfupOffices);
        self::assertSame(['bordeaux', 'lyon'], $companyMember->getFormattedRelatedAfupOffices());

        $companyMember->setFormattedRelatedAfupOffices([]);
        self::assertNull($companyMember->relatedAfupOffices);
    }

    #[DataProvider('twitterHandles')]
    public function testCleanedTwitterHandle(?string $handle, ?string $expected): void
    {
        $companyMember = new CompanyMember();
        $companyMember->twitterHandle = $handle;

        self::assertSame($expected, $companyMember->getCleanedTwitterHandle());
    }

    /**
     * @return array<string, array{?string, ?string}>
     */
    public static function twitterHandles(): array
    {
        return [
            'null' => [null, null],
            'vide' => ['', null],
            'arobase' => ['@afup', 'afup'],
            'url' => ['https://twitter.com/afup', 'afup'],
        ];
    }

    /**
     * @param list<string> $tags
     */
    #[DataProvider('formations')]
    public function testProposeDesFormations(?string $url, array $tags, bool $expectedHasUrl, bool $expectedHasFormations): void
    {
        $companyMember = new CompanyMember();
        $companyMember->formationsUrl = $url;
        $companyMember->setTagsFormation(array_map(static fn(string $libelle): TagFormation => new TagFormation($libelle), $tags));

        self::assertSame($expectedHasUrl, $companyMember->hasFormationsUrl());
        self::assertSame($expectedHasFormations, $companyMember->proposeDesFormations());
    }

    /**
     * @return iterable<string, array{?string, list<string>, bool, bool}>
     */
    public static function formations(): iterable
    {
        yield 'URL et domaine' => ['https://example.com/formations', ['Sécurité'], true, true];
        // Après la suppression par l'AFUP de son dernier domaine.
        yield 'URL sans domaine' => ['https://example.com/formations', [], true, false];
        yield 'domaine sans URL' => [null, ['Sécurité'], false, false];
        yield 'URL vide' => ['', ['Sécurité'], false, false];
        yield 'rien' => [null, [], false, false];
    }

    public function testSlug(): void
    {
        $companyMember = new CompanyMember();
        $companyMember->companyName = 'Société Générale & Co';

        self::assertSame('societe-generale-co', $companyMember->getSlug());
    }

    public function testValidInvitationsIgnoresEmptyEntries(): void
    {
        $invitation = new CompanyMemberInvitation();
        $companyMember = new CompanyMember();
        $companyMember->invitations = [null, $invitation, null];

        self::assertSame([1 => $invitation], $companyMember->getValidInvitations());
    }

    public function testMissingPublicProfileInformation(): void
    {
        $companyMember = new CompanyMember();
        $companyMember->description = '   ';

        self::assertSame(
            ['le logo', 'la description', "l'activation de la page publique"],
            $companyMember->getMissingPublicProfileInformation(),
        );

        $companyMember->logoUrl = '1.png';
        $companyMember->description = 'Une entreprise PHP';
        $companyMember->publicProfileEnabled = true;

        self::assertSame([], $companyMember->getMissingPublicProfileInformation());
    }
}
