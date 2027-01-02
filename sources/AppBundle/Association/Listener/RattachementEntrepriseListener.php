<?php

declare(strict_types=1);

namespace AppBundle\Association\Listener;

use AppBundle\Association\CompanyMembership\RattachementEntrepriseTracker;
use AppBundle\Association\Event\CompanyDeletedEvent;
use AppBundle\Association\Event\NewMemberEvent;
use AppBundle\Association\Event\UserDeletedEvent;
use AppBundle\Association\Event\UserDisabledEvent;
use AppBundle\Association\Event\UserUpdatedEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final readonly class RattachementEntrepriseListener
{
    public function __construct(private RattachementEntrepriseTracker $tracker) {}

    #[AsEventListener]
    public function onUserUpdated(UserUpdatedEvent $event): void
    {
        $this->tracker->synchronize($event->user);
    }

    #[AsEventListener]
    public function onNewMember(NewMemberEvent $event): void
    {
        $this->tracker->synchronize($event->user);
    }

    #[AsEventListener]
    public function onUserDisabled(UserDisabledEvent $event): void
    {
        $this->tracker->synchronize($event->user);
    }

    #[AsEventListener]
    public function onUserDeleted(UserDeletedEvent $event): void
    {
        $this->tracker->forget($event->userId);
    }

    #[AsEventListener]
    public function onCompanyDeleted(CompanyDeletedEvent $event): void
    {
        $this->tracker->forgetCompany($event->companyId);
    }
}
