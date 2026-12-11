<?php

declare(strict_types=1);

namespace AppBundle\IntegrationTests;

use AppBundle\Doctrine\Type\UnixTimestampType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class AppKernelTest extends KernelTestCase
{
    private string $timezone;

    protected function setUp(): void
    {
        $this->timezone = date_default_timezone_get();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        date_default_timezone_set($this->timezone);
    }

    public function testLeDemarrageFixeLeFuseauHoraireDeParis(): void
    {
        // En prod, PHP est en UTC
        date_default_timezone_set('UTC');

        self::bootKernel();

        self::assertSame(UnixTimestampType::TIMEZONE, date_default_timezone_get());
    }
}
