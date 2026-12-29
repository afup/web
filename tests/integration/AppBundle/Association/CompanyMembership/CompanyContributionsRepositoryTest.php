<?php

declare(strict_types=1);

namespace AppBundle\IntegrationTests\Association\CompanyMembership;

use Afup\Tests\Support\IntegrationTestCase;
use AppBundle\Association\CompanyMembership\CompanyContributionsRepository;
use AppBundle\Association\MemberType;
use AppBundle\Association\Model\User;
use AppBundle\Event\Enum\InscriptionEtat;
use AppBundle\Event\Talk\PublishedEvent;
use Doctrine\DBAL\Connection;

final class CompanyContributionsRepositoryTest extends IntegrationTestCase
{
    private const int COMPANY_ID = 10;
    private const int OTHER_COMPANY_ID = 11;

    private Connection $connection;
    private CompanyContributionsRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection = self::getContainer()->get(Connection::class);
        $this->repository = new CompanyContributionsRepository($this->connection);

        $this->insertPerson(100, 'Alice@Corp.fr', self::COMPANY_ID, User::STATUS_ACTIVE);
        $this->insertPerson(101, 'bob@corp.fr', self::COMPANY_ID, User::STATUS_ACTIVE);
        $this->insertPerson(102, 'ancien@corp.fr', self::COMPANY_ID, User::STATUS_INACTIVE);
        $this->insertPerson(103, 'attente@corp.fr', self::COMPANY_ID, User::STATUS_PENDING);
        $this->insertPerson(104, 'autre@ailleurs.fr', self::OTHER_COMPANY_ID, User::STATUS_ACTIVE);
        $this->insertPerson(105, 'independant@corp.fr', 0, User::STATUS_ACTIVE);
    }

    public function testActiveMembersAreThePeopleCurrentlyAttachedAndActive(): void
    {
        self::assertSame(2, $this->repository->countActiveMembers(self::COMPANY_ID));
        self::assertSame(['alice@corp.fr', 'bob@corp.fr'], $this->repository->getActiveMemberEmails(self::COMPANY_ID));
        self::assertSame(0, $this->repository->countActiveMembers(99));
        self::assertSame([], $this->repository->getActiveMemberEmails(99));
    }

    public function testAttendedEventsComeFromCompanyTicketsAndMembersTickets(): void
    {
        $this->insertEvent(1, 'Forum PHP 2022', '2022-10-13');
        $this->insertEvent(2, 'AFUP Day 2023', '2023-05-12');
        $this->insertEvent(3, 'Forum PHP 2023', '2023-10-12');
        $this->insertEvent(4, 'Forum PHP 2024', '2024-10-10');
        $this->insertEvent(5, 'AFUP Day 2024', '2024-05-24');
        $this->insertEvent(6, 'Évènement à venir', date('Y-m-d', strtotime('+1 month')));
        $this->insertEvent(7, 'Forum PHP 2021', '2021-10-14');
        $this->insertEvent(8, 'Forum PHP 2020', '2020-10-22');

        // Billet au nom de l'entreprise, sans email d'un rattaché.
        $this->insertTicket(1, 'externe@prestataire.fr', InscriptionEtat::Reglee->value, MemberType::MemberCompany, self::COMPANY_ID);
        // Billet d'un rattaché, casse différente, invité.
        $this->insertTicket(2, 'ALICE@corp.fr', InscriptionEtat::Invitation->value);
        // Deux billets sur le même évènement : il n'apparaît qu'une fois.
        $this->insertTicket(3, 'alice@corp.fr', InscriptionEtat::Reglee->value);
        $this->insertTicket(3, 'bob@corp.fr', InscriptionEtat::Reglee->value);
        // Exclus : billet non payé, évènement à venir, billet d'une autre entreprise, ancien rattaché.
        $this->insertTicket(4, 'bob@corp.fr', InscriptionEtat::Creee->value);
        $this->insertTicket(6, 'bob@corp.fr', InscriptionEtat::Reglee->value);
        $this->insertTicket(5, 'autre@ailleurs.fr', InscriptionEtat::Reglee->value, MemberType::MemberCompany, self::OTHER_COMPANY_ID);
        $this->insertTicket(7, 'ancien@corp.fr', InscriptionEtat::Reglee->value);
        // Exclu aussi : le billet d'une personne physique dont l'id est égal à celui de l'entreprise.
        $this->insertTicket(8, 'homonyme@ailleurs.fr', InscriptionEtat::Reglee->value, MemberType::MemberPhysical, self::COMPANY_ID);

        $emails = $this->repository->getActiveMemberEmails(self::COMPANY_ID);

        self::assertSame(
            [[3, 'Forum PHP 2023', '2023-10-12'], [2, 'AFUP Day 2023', '2023-05-12'], [1, 'Forum PHP 2022', '2022-10-13']],
            array_map(
                static fn(PublishedEvent $event): array => [$event->id, $event->title, $event->dateStart?->format('Y-m-d')],
                $this->repository->getAttendedEvents(self::COMPANY_ID, $emails),
            ),
        );

        // Sans personne rattachée, seuls les billets au nom de l'entreprise comptent.
        self::assertSame(
            [1],
            array_map(static fn(PublishedEvent $event): int => $event->id, $this->repository->getAttendedEvents(self::COMPANY_ID, [])),
        );
    }

    private function insertPerson(int $id, string $email, int $companyId, int $status): void
    {
        $this->connection->insert('afup_personnes_physiques', [
            'id' => $id,
            'login' => 'login' . $id,
            'email' => $email,
            'nom' => 'Nom' . $id,
            'prenom' => 'Prénom',
            'id_personne_morale' => $companyId,
            'etat' => $status,
            'adresse' => '',
            'roles' => '[]',
        ]);
    }

    private function insertEvent(int $id, string $title, string $start): void
    {
        $this->connection->insert('afup_forum', [
            'id' => $id,
            'titre' => $title,
            'path' => 'event' . $id,
            'date_debut' => $start,
            'date_fin' => date('Y-m-d', (int) strtotime($start . ' +1 day')),
            'nb_places' => 100,
        ]);
    }

    private function insertTicket(int $eventId, string $email, int $status, MemberType $memberType = MemberType::MemberPhysical, ?int $memberId = null): void
    {
        $this->connection->insert('afup_inscription_forum', [
            'id_forum' => $eventId,
            'email' => $email,
            'etat' => $status,
            'member_type' => $memberType->value,
            'id_member' => $memberId,
            'date' => time(),
        ]);
    }
}
