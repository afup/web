<?php

declare(strict_types=1);

namespace AppBundle\Tests\Slack\Enum;

use AppBundle\Slack\Enum\MemberCheckReason;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MemberCheckReasonTest extends TestCase
{
    #[DataProvider('provideReasons')]
    public function testEveryReasonHasALabel(MemberCheckReason $reason): void
    {
        self::assertNotSame('', $reason->label());
    }

    /**
     * @return iterable<string, array{MemberCheckReason}>
     */
    public static function provideReasons(): iterable
    {
        foreach (MemberCheckReason::cases() as $reason) {
            yield $reason->name => [$reason];
        }
    }
}
