<?php

declare(strict_types=1);

namespace AppBundle\Tests\Association\CompanyMembership;

use AppBundle\Association\CompanyMembership\DetecteurRobot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DetecteurRobotTest extends TestCase
{
    #[DataProvider('userAgents')]
    public function testIsRobot(?string $userAgent, bool $robot): void
    {
        self::assertSame($robot, new DetecteurRobot()->isRobot($userAgent));
    }

    /**
     * @return iterable<string, array{?string, bool}>
     */
    public static function userAgents(): iterable
    {
        yield 'sans User-Agent' => [null, true];
        yield 'User-Agent vide' => ['', true];
        yield 'Googlebot' => ['Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', true];
        yield 'Firefox' => ['Mozilla/5.0 (X11; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0', false];
    }
}
