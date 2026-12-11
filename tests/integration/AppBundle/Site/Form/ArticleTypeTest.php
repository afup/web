<?php

declare(strict_types=1);

namespace AppBundle\IntegrationTests\Site\Form;

use AppBundle\Site\Entity\Article;
use AppBundle\Site\Form\ArticleType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;

final class ArticleTypeTest extends KernelTestCase
{
    private string $timezone;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->timezone = date_default_timezone_get();
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);
        parent::tearDown();
    }

    public function testLaDatePublicationSaisieEstEnHeureDeParisQuelQueSoitLeFuseauDePhp(): void
    {
        date_default_timezone_set('UTC');

        $form = self::getContainer()->get(FormFactoryInterface::class)->create(ArticleType::class, new Article());
        $form->get('datePublication')->submit('2026-12-11T08:00');

        $datePublication = $form->get('datePublication')->getData();
        self::assertInstanceOf(\DateTimeInterface::class, $datePublication);
        self::assertSame('2026-12-11T07:00:00+00:00', $datePublication->format(\DATE_ATOM));
        self::assertSame('2026-12-11T08:00', $form->get('datePublication')->getViewData());
    }
}
