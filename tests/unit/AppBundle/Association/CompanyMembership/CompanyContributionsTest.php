<?php

declare(strict_types=1);

namespace AppBundle\Tests\Association\CompanyMembership;

use AppBundle\Association\CompanyMembership\CompanyContributions;
use AppBundle\Event\Talk\PublishedEvent;
use AppBundle\Event\Talk\PublishedTalk;
use AppBundle\Event\Talk\TalkWithEvent;
use PHPUnit\Framework\TestCase;

final class CompanyContributionsTest extends TestCase
{
    public function testAttendedEventsAreGroupedByStartYearFromTheMostRecent(): void
    {
        $forum2023 = new PublishedEvent(1, 'Forum PHP 2023', 'forumphp2023', new \DateTimeImmutable('2023-10-12'));
        $afupDay2023 = new PublishedEvent(2, 'AFUP Day 2023', 'afupday2023', new \DateTimeImmutable('2023-05-12'));
        $forum2021 = new PublishedEvent(3, 'Forum PHP 2021', 'forumphp2021', new \DateTimeImmutable('2021-10-14'));
        $sansDate = new PublishedEvent(4, 'Sans date', 'sansdate');

        // Ordre de lecture volontairement mélangé : le regroupement trie les années, pas les évènements d'une année.
        $contributions = new CompanyContributions(0, [$forum2021, $forum2023, $sansDate, $afupDay2023], []);

        self::assertSame(
            [2023 => [$forum2023, $afupDay2023], 2021 => [$forum2021]],
            $contributions->getAttendedEventsByYear(),
        );
    }

    public function testTalksAreGroupedBySlotYearFromTheMostRecent(): void
    {
        $event = new PublishedEvent(1, 'Forum PHP', 'forumphp');
        $talk = static fn(int $id, string $startsAt): TalkWithEvent => new TalkWithEvent(
            new PublishedTalk($id, 'Talk ' . $id),
            $event,
            new \DateTimeImmutable($startsAt),
            [],
        );
        $talk2019a = $talk(1, '2019-10-24 10:00');
        $talk2019b = $talk(2, '2019-10-24 14:00');
        $talk2021 = $talk(3, '2021-10-14 10:00');

        $contributions = new CompanyContributions(0, [], [$talk2019a, $talk2021, $talk2019b]);

        self::assertSame(
            [2021 => [$talk2021], 2019 => [$talk2019a, $talk2019b]],
            $contributions->getTalksByYear(),
        );
    }

    public function testNothingToGroupWithoutContributions(): void
    {
        $contributions = new CompanyContributions(0, [], []);

        self::assertSame([], $contributions->getAttendedEventsByYear());
        self::assertSame([], $contributions->getTalksByYear());
    }
}
