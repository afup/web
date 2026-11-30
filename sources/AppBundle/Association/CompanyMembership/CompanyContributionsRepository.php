<?php

declare(strict_types=1);

namespace AppBundle\Association\CompanyMembership;

use AppBundle\Association\MemberType;
use AppBundle\Association\Model\User;
use AppBundle\Event\Enum\InscriptionEtat;
use AppBundle\Event\Talk\PublishedEvent;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Webmozart\Assert\Assert;

/**
 * Ce qu'une entreprise adhérente apporte à l'AFUP, vu depuis les personnes qui lui sont rattachées aujourd'hui, lu en DBAL.
 */
readonly class CompanyContributionsRepository
{
    public function __construct(private Connection $connection) {}

    public function countActiveMembers(int $companyId): int
    {
        $count = $this->connection->fetchOne(
            'SELECT COUNT(*) FROM afup_personnes_physiques WHERE id_personne_morale = :companyId AND etat = :active',
            ['companyId' => $companyId, 'active' => User::STATUS_ACTIVE],
        );
        Assert::integerish($count);

        return (int) $count;
    }

    /**
     * Les adresses email (non vides) des personnes actives rattachées à l'entreprise, en minuscules.
     *
     * @return list<string>
     */
    public function getActiveMemberEmails(int $companyId): array
    {
        return array_map(
            static function (mixed $email): string {
                Assert::string($email);

                return mb_strtolower($email);
            },
            $this->connection->fetchFirstColumn(
                "SELECT email FROM afup_personnes_physiques WHERE id_personne_morale = :companyId AND etat = :active AND email <> '' ORDER BY id",
                ['companyId' => $companyId, 'active' => User::STATUS_ACTIVE],
            ),
        );
    }

    /**
     * Les évènements terminés auxquels l'entreprise a envoyé quelqu'un, du plus récent au plus ancien : un billet payé
     * ou invité au nom de l'entreprise, ou à l'adresse email de l'une des personnes données (sans tenir compte de la casse).
     *
     * @param list<string> $memberEmails
     *
     * @return list<PublishedEvent>
     */
    public function getAttendedEvents(int $companyId, array $memberEmails): array
    {
        $params = [
            'statuses' => [InscriptionEtat::Reglee->value, InscriptionEtat::Invitation->value],
            'companyType' => MemberType::MemberCompany->value,
            'companyId' => $companyId,
        ];
        $types = ['statuses' => ArrayParameterType::INTEGER];
        $emailCondition = '';
        if ($memberEmails !== []) {
            $emailCondition = 'OR LOWER(ticket.email) IN (:emails)';
            $params['emails'] = array_map(mb_strtolower(...), $memberEmails);
            $types['emails'] = ArrayParameterType::STRING;
        }

        $rows = $this->connection->fetchAllAssociative(
            'SELECT event.id, event.titre, event.path, event.date_debut, event.date_fin
            FROM afup_forum event
            WHERE event.date_fin < NOW()
            AND EXISTS (
                SELECT 1 FROM afup_inscription_forum ticket
                WHERE ticket.id_forum = event.id
                AND ticket.etat IN (:statuses)
                AND (
                    (ticket.member_type = :companyType AND ticket.id_member = :companyId)
                    ' . $emailCondition . '
                )
            )
            ORDER BY event.date_debut DESC, event.id DESC',
            $params,
            $types,
        );

        return array_map(static function (array $row): PublishedEvent {
            Assert::integerish($row['id']);
            Assert::string($row['titre']);
            Assert::string($row['path']);

            return new PublishedEvent(
                (int) $row['id'],
                $row['titre'],
                $row['path'],
                is_string($row['date_debut']) ? new \DateTimeImmutable($row['date_debut']) : null,
                is_string($row['date_fin']) ? new \DateTimeImmutable($row['date_fin']) : null,
            );
        }, $rows);
    }
}
