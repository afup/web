<?php

declare(strict_types=1);

namespace AppBundle\IntegrationTests\Association\SponsoringAnnuel;

use Afup\Tests\Support\IntegrationTestCase;
use AppBundle\Association\Entity\SponsoringAnnuel;
use AppBundle\Association\Enum\NiveauSponsoring;
use AppBundle\Association\Enum\RappelRenouvellement;
use AppBundle\Association\SponsoringAnnuel\RappelDu;
use AppBundle\Association\SponsoringAnnuel\RappelRenouvellementMailer;
use AppBundle\Association\SponsoringAnnuel\RappelsRenouvellement;
use AppBundle\Email\Mailer\MailUser;
use Doctrine\DBAL\Connection;

final class RappelsRenouvellementTest extends IntegrationTestCase
{
    private const int ENTREPRISE = 10;

    /**
     * Rappels passés au mailer : entreprise, rappel, adresses des destinataires.
     *
     * @var list<array{string, RappelRenouvellement, list<string>}>
     */
    private array $envois = [];

    private bool $envoiReussi = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->entreprise(self::ENTREPRISE);
        $this->personne(self::ENTREPRISE, 'gestionnaire', ['ROLE_COMPANY_MANAGER']);
        $this->personne(self::ENTREPRISE, 'salarie', []);
        // L'état d'une personne ne reflète que la cotisation : un gestionnaire inactif reçoit aussi le rappel.
        $this->personne(self::ENTREPRISE, 'inactif', ['ROLE_COMPANY_MANAGER'], etat: 0);
        $this->entreprise(12);
        $this->personne(12, 'autre', ['ROLE_COMPANY_MANAGER']);
    }

    public function testEachReminderIsSentOnceToActiveManagersWhenItsThresholdIsReached(): void
    {
        $this->sponsoring(self::ENTREPRISE, '2026-01-01', '2026-12-31');
        $service = $this->service();

        // Fin le 31/12 : 46 jours restants le 16/11, 45 le 17/11.
        self::assertSame([], $service->envoyer(new \DateTimeImmutable('2026-11-16 05:15')));

        $rappels = $service->envoyer(new \DateTimeImmutable('2026-11-17 05:15'));
        self::assertSame([RappelRenouvellement::J45], array_map(static fn(RappelDu $rappelDu): RappelRenouvellement => $rappelDu->rappel, $rappels));
        self::assertTrue($rappels[0]->envoye);
        self::assertSame([['Société 10', RappelRenouvellement::J45, ['gestionnaire@afup.test', 'inactif@afup.test']]], $this->envois);

        // Relancée le même jour, la commande n'envoie rien de plus.
        self::assertSame([], $service->envoyer(new \DateTimeImmutable('2026-11-17 18:00')));
        // 21 jours restants le 11/12, 20 le 12/12.
        self::assertSame([], $service->envoyer(new \DateTimeImmutable('2026-12-11 05:15')));

        $service->envoyer(new \DateTimeImmutable('2026-12-12 05:15'));
        self::assertSame(RappelRenouvellement::J20, $this->envois[1][1]);
        self::assertCount(2, $this->envois);

        // Le sponsoring est terminé : plus de rappel.
        self::assertSame([], $service->envoyer(new \DateTimeImmutable('2027-01-01 05:15')));
    }

    public function testOnlyTheMostUrgentReminderIsSentWhenTheFirstOneWasMissed(): void
    {
        $this->sponsoring(self::ENTREPRISE, '2026-01-01', '2026-12-31');

        $this->service()->envoyer(new \DateTimeImmutable('2026-12-20 05:15'));

        self::assertSame([['Société 10', RappelRenouvellement::J20, ['gestionnaire@afup.test', 'inactif@afup.test']]], $this->envois);
    }

    public function testNoReminderWhenTheNextSponsoringIsPlanned(): void
    {
        $this->sponsoring(self::ENTREPRISE, '2026-01-01', '2026-12-31');
        $this->sponsoring(self::ENTREPRISE, '2027-01-01', '2027-12-31');

        self::assertSame([], $this->service()->envoyer(new \DateTimeImmutable('2026-12-20 05:15')));
    }

    public function testACompanyWithoutManagerStillGetsAReminderThroughTheSponsorsTeam(): void
    {
        $this->entreprise(11);
        $this->sponsoring(11, '2026-01-01', '2026-12-31');

        $this->service()->envoyer(new \DateTimeImmutable('2026-12-20 05:15'));

        self::assertSame([['Société 11', RappelRenouvellement::J20, []]], $this->envois);
    }

    public function testAFailedReminderIsRetriedTheNextDay(): void
    {
        $this->sponsoring(self::ENTREPRISE, '2026-01-01', '2026-12-31');
        $service = $this->service();

        $this->envoiReussi = false;
        self::assertFalse($service->envoyer(new \DateTimeImmutable('2026-11-17 05:15'))[0]->envoye);

        $this->envoiReussi = true;
        self::assertTrue($service->envoyer(new \DateTimeImmutable('2026-11-18 05:15'))[0]->envoye);
        self::assertCount(2, $this->envois);
    }

    public function testDryRunSendsNothing(): void
    {
        $this->sponsoring(self::ENTREPRISE, '2026-01-01', '2026-12-31');
        $service = $this->service();

        $rappels = $service->envoyer(new \DateTimeImmutable('2026-11-17 05:15'), simulation: true);

        self::assertSame(['gestionnaire@afup.test', 'inactif@afup.test'], $rappels[0]->destinataires);
        self::assertFalse($rappels[0]->envoye);
        self::assertSame([], $this->envois);
        self::assertCount(1, $service->envoyer(new \DateTimeImmutable('2026-11-17 05:15')));
    }

    private function service(): RappelsRenouvellement
    {
        $mailer = $this->createStub(RappelRenouvellementMailer::class);
        $mailer
            ->method('envoyer')
            ->willReturnCallback(function (SponsoringAnnuel $sponsoring, RappelRenouvellement $rappel, array $gestionnaires): bool {
                $this->envois[] = [
                    $sponsoring->entreprise->companyName,
                    $rappel,
                    array_map(static fn(MailUser $gestionnaire): string => $gestionnaire->getEmail(), $gestionnaires),
                ];

                return $this->envoiReussi;
            });

        self::getContainer()->set(RappelRenouvellementMailer::class, $mailer);

        return self::getContainer()->get(RappelsRenouvellement::class);
    }

    private function entreprise(int $id): void
    {
        self::getContainer()->get(Connection::class)->insert('afup_personnes_morales', ['id' => $id, 'raison_sociale' => 'Société ' . $id, 'adresse' => '']);
    }

    /**
     * @param list<string> $roles
     */
    private function personne(int $entrepriseId, string $login, array $roles, int $etat = 1): void
    {
        self::getContainer()->get(Connection::class)->insert('afup_personnes_physiques', [
            'id_personne_morale' => $entrepriseId,
            'login' => $login,
            'mot_de_passe' => '',
            'email' => $login . '@afup.test',
            'nom' => 'Nom',
            'prenom' => 'Prénom',
            'roles' => json_encode($roles),
            'adresse' => '',
            'etat' => $etat,
        ]);
    }

    private function sponsoring(int $entrepriseId, string $debut, string $fin): void
    {
        self::getContainer()->get(Connection::class)->insert('afup_sponsoring_annuel', [
            'id_personne_morale' => $entrepriseId, 'date_debut' => $debut, 'date_fin' => $fin, 'niveau' => NiveauSponsoring::Or->value,
        ]);
    }
}
