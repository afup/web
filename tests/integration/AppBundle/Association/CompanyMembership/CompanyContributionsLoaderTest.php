<?php

declare(strict_types=1);

namespace AppBundle\IntegrationTests\Association\CompanyMembership;

use Afup\Tests\Support\IntegrationTestCase;
use AppBundle\Association\CompanyMembership\CompanyContributionsLoader;
use AppBundle\Association\CompanyMembership\CompanyContributionsRepository;
use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Model\User;
use AppBundle\Event\Model\Talk;
use AppBundle\Event\Enum\InscriptionEtat;
use AppBundle\Event\Talk\PublishedEvent;
use AppBundle\Event\Talk\PublishedTalkRepository;
use AppBundle\Event\Talk\TalkWithEvent;
use Doctrine\DBAL\Connection;

/**
 * L'assemblage seulement : les règles de chaque requête sont testées avec leur repository,
 * le regroupement par année avec CompanyContributions.
 */
final class CompanyContributionsLoaderTest extends IntegrationTestCase
{
    private const int COMPANY_ID = 10;

    public function testTheEmailsOfActiveMembersSelectAttendanceAndTalks(): void
    {
        $connection = self::getContainer()->get(Connection::class);

        foreach ([[100, 'alice@corp.fr', User::STATUS_ACTIVE], [101, 'ancien@corp.fr', User::STATUS_INACTIVE]] as [$id, $email, $status]) {
            $connection->insert('afup_personnes_physiques', [
                'id' => $id, 'login' => 'login' . $id, 'email' => $email, 'nom' => 'Nom' . $id, 'prenom' => 'Prénom',
                'id_personne_morale' => self::COMPANY_ID, 'etat' => $status, 'adresse' => '', 'roles' => '[]',
            ]);
        }
        $connection->insert('afup_forum', ['id' => 1, 'titre' => 'Forum PHP 2023', 'path' => 'forumphp2023', 'nb_places' => 100, 'date_debut' => '2023-10-12', 'date_fin' => '2023-10-13']);

        // Alice (active) et l'ancien rattaché ont chacun un billet et un talk : seuls ceux d'Alice comptent.
        foreach ([[50, 'alice@corp.fr', 500], [51, 'ancien@corp.fr', 501]] as [$speakerId, $email, $talkId]) {
            $connection->insert('afup_inscription_forum', ['id_forum' => 1, 'email' => $email, 'etat' => InscriptionEtat::Reglee->value, 'date' => time()]);
            $connection->insert('afup_conferenciers', ['conferencier_id' => $speakerId, 'id_forum' => 1, 'prenom' => 'Prénom', 'nom' => 'Nom', 'email' => $email, 'biographie' => '']);
            $connection->insert('afup_sessions', ['session_id' => $talkId, 'id_forum' => 1, 'date_soumission' => '2023-01-01', 'titre' => 'Talk ' . $talkId, 'abstract' => '', 'genre' => Talk::TYPE_FULL_LONG, 'plannifie' => 1]);
            $connection->insert('afup_conferenciers_sessions', ['session_id' => $talkId, 'conferencier_id' => $speakerId]);
            $connection->insert('afup_forum_planning', ['id_session' => $talkId, 'debut' => strtotime('2023-10-12 10:00'), 'fin' => strtotime('2023-10-12 10:40'), 'id_forum' => 1]);
        }

        $companyMember = new CompanyMember();
        $companyMember->id = self::COMPANY_ID;

        $loader = new CompanyContributionsLoader(new CompanyContributionsRepository($connection), new PublishedTalkRepository($connection));
        $contributions = $loader->load($companyMember);

        self::assertSame(1, $contributions->memberCount);
        self::assertSame([1], array_map(static fn(PublishedEvent $event): int => $event->id, $contributions->attendedEvents));
        self::assertSame([500], array_map(static fn(TalkWithEvent $talk): int => $talk->talk->id, $contributions->talks));
    }
}
