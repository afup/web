<?php

declare(strict_types=1);

namespace AppBundle\Association\CompanyMembership;

use AppBundle\Event\Talk\PublishedEvent;
use AppBundle\Event\Talk\TalkWithEvent;

/**
 * Ce qu'une entreprise adhérente apporte à l'AFUP, à travers les personnes qui lui sont rattachées aujourd'hui :
 * leur nombre, les évènements où elle a envoyé quelqu'un et les talks publiés de ses speakers.
 */
final readonly class CompanyContributions
{
    /**
     * @param list<PublishedEvent> $attendedEvents du plus récent au plus ancien
     * @param list<TalkWithEvent> $talks du plus récent au plus ancien
     */
    public function __construct(
        public int $memberCount,
        public array $attendedEvents,
        public array $talks,
    ) {}

    /**
     * @return array<int, non-empty-list<PublishedEvent>> par année de début, de la plus récente à la plus ancienne
     */
    public function getAttendedEventsByYear(): array
    {
        $byYear = [];
        foreach ($this->attendedEvents as $event) {
            if (null !== $event->dateStart) {
                $byYear[(int) $event->dateStart->format('Y')][] = $event;
            }
        }
        krsort($byYear);

        return $byYear;
    }

    /**
     * @return array<int, non-empty-list<TalkWithEvent>> par année du créneau, de la plus récente à la plus ancienne
     */
    public function getTalksByYear(): array
    {
        $byYear = [];
        foreach ($this->talks as $talk) {
            $byYear[(int) $talk->startsAt->format('Y')][] = $talk;
        }
        krsort($byYear);

        return $byYear;
    }
}
