<?php

declare(strict_types=1);

namespace AppBundle\Association\Event;

final readonly class UserDeletedEvent
{
    public function __construct(public int $userId) {}
}
