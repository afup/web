<?php

declare(strict_types=1);

namespace Afup\Tests\Support\Indexation;

use AppBundle\Indexation\Talks\Runner;

/**
 * Indexation des conférences sans appel à Algolia.
 */
final class FakeTalksRunner extends Runner
{
    public int $executions = 0;
    public bool $echec = false;

    public function __construct() {}

    #[\Override]
    public function run(): void
    {
        $this->executions++;
        if ($this->echec) {
            throw new \RuntimeException('Algolia indisponible');
        }
    }
}
