<?php

declare(strict_types=1);

namespace AppBundle\Tests\Listener;

use AppBundle\Listener\AfterResponse;
use PHPUnit\Framework\TestCase;

final class AfterResponseTest extends TestCase
{
    public function testDeferredTasksRunOnceInOrder(): void
    {
        $calls = [];
        $afterResponse = new AfterResponse();
        $afterResponse->defer(function () use (&$calls): void {
            $calls[] = 'first';
        });
        $afterResponse->defer(function () use (&$calls): void {
            $calls[] = 'second';
        });

        self::assertSame([], $calls);

        $afterResponse->run();
        $afterResponse->run();

        self::assertSame(['first', 'second'], $calls);
    }
}
