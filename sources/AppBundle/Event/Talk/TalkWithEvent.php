<?php

declare(strict_types=1);

namespace AppBundle\Event\Talk;

/**
 * Un talk publié avec son édition, le début de son créneau et ses speakers (les lignes speaker de cette édition).
 */
final readonly class TalkWithEvent
{
    /**
     * @param list<PublishedSpeaker> $speakers
     */
    public function __construct(
        public PublishedTalk $talk,
        public PublishedEvent $event,
        public \DateTimeImmutable $startsAt,
        public array $speakers,
    ) {}
}
