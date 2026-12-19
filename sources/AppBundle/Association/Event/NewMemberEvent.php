<?php

declare(strict_types=1);

namespace AppBundle\Association\Event;

use AppBundle\Association\Model\User;

final readonly class NewMemberEvent
{
    public function __construct(public User $user) {}
}
