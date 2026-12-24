<?php

declare(strict_types=1);

namespace AppBundle\Tests\Twig;

use AppBundle\SocialNetwork\Bluesky\BlueskyOembedClient;
use AppBundle\Twig\TwigExtension;
use Parsedown;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class TwigExtensionTest extends TestCase
{
    public function testMarkdownSafeEscapesHtml(): void
    {
        $html = $this->render('<b>x</b> <script>alert(1)</script>');

        self::assertStringNotContainsString('<b>', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $html);
    }

    public function testMarkdownSafeNeutralizesUnsafeLinks(): void
    {
        $html = $this->render('[clic](javascript:alert(1))');

        self::assertStringNotContainsString('href="javascript:', $html);
    }

    public function testMarkdownSafeRendersMarkdown(): void
    {
        $html = $this->render("*emphase*\n\n- un\n- deux\n\n[AFUP](https://afup.org)");

        self::assertStringContainsString('<em>emphase</em>', $html);
        self::assertStringContainsString('<li>un</li>', $html);
        self::assertStringContainsString('<a href="https://afup.org">AFUP</a>', $html);
    }

    public function testMarkdownSafeAcceptsNull(): void
    {
        self::assertSame('', $this->render(null));
    }

    private function render(?string $text): string
    {
        $safeParsedown = new Parsedown();
        $safeParsedown->setSafeMode(true);

        $extension = new TwigExtension(
            new Parsedown(),
            new Parsedown(),
            $safeParsedown,
            new BlueskyOembedClient(new MockHttpClient(), new ArrayAdapter()),
            false,
            '',
        );

        $twig = new Environment(new ArrayLoader(['tpl' => '{{ text|markdown_safe }}']), ['autoescape' => 'html']);
        $twig->addExtension($extension);

        return $twig->render('tpl', ['text' => $text]);
    }
}
