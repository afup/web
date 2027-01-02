<?php

declare(strict_types=1);

namespace AppBundle\Association\Event;

final readonly class CompanyDeletedEvent
{
    public function __construct(public int $companyId) {}
}
