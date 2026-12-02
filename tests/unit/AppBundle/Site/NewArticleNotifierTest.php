<?php

declare(strict_types=1);

namespace AppBundle\Tests\Site;

use AppBundle\Markdown\Markdown;
use AppBundle\Site\ArticleImageStorage;
use AppBundle\Site\Entity\Article;
use AppBundle\Site\Enum\ArticleTheme;
use AppBundle\Site\NewArticleNotifier;
use AppBundle\Slack\MembresClient;
use AppBundle\Twig\NewsResumeExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

final class NewArticleNotifierTest extends TestCase
{
    private string $imageDirectory;

    protected function setUp(): void
    {
        $this->imageDirectory = sys_get_temp_dir() . '/afup-new-article-notifier-' . bin2hex(random_bytes(4));
        new Filesystem()->mkdir($this->imageDirectory);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->imageDirectory);
    }

    public function testPostsMessageOnGeneralChannel(): void
    {
        $response = new JsonMockResponse(['ok' => true]);
        $client = new MockHttpClient([$response]);

        touch($this->imageDirectory . '/forum-php-1234abcd.jpg');
        $article = $this->createArticle();
        $article->image = 'forum-php-1234abcd.jpg';
        $article->theme = ArticleTheme::AfupSoutien;
        $article->description = 'Le *programme* du <Forum PHP> & plus encore.';

        self::assertTrue($this->createNotifier($client)->notify($article));
        self::assertSame(1, $client->getRequestsCount());
        $body = json_decode((string) $response->getRequestOptions()['body'], true);

        self::assertSame('C0GENERAL', $body['channel']);
        self::assertSame(
            'Nouvel article sur le blog AFUP : Le &lt;Forum PHP&gt; &amp; vous – https://afup.org/news/42-forum-php',
            $body['text'],
        );
        self::assertSame([
            [
                'type' => 'header',
                'text' => ['type' => 'plain_text', 'text' => ':newspaper: Le <Forum PHP> & vous', 'emoji' => true],
            ],
            [
                'type' => 'section',
                'text' => ['type' => 'plain_text', 'text' => 'Le *programme* du <Forum PHP> & plus encore.', 'emoji' => true],
            ],
            [
                'type' => 'image',
                'image_url' => 'https://afup.org/uploads/articles/forum-php-1234abcd.jpg',
                'alt_text' => 'Le <Forum PHP> & vous',
            ],
            [
                'type' => 'context',
                'elements' => [
                    ['type' => 'mrkdwn', 'text' => ':date: 14/02/2050 · L\'AFUP soutient'],
                ],
            ],
            [
                'type' => 'actions',
                'elements' => [
                    [
                        'type' => 'button',
                        'text' => ['type' => 'plain_text', 'text' => 'Lire l\'article'],
                        'url' => 'https://afup.org/news/42-forum-php',
                        'style' => 'primary',
                    ],
                ],
            ],
        ], $body['blocks']);
    }

    public function testFallsBackOnResumeWithoutImageNorTheme(): void
    {
        $response = new JsonMockResponse(['ok' => true]);
        $client = new MockHttpClient([$response]);

        $article = $this->createArticle();
        // Image référencée mais absente du disque : pas de bloc image
        $article->image = 'absente.jpg';
        $article->chapeau = "Un **chapeau** en <em>Markdown</em> &\nsur deux lignes";

        self::assertTrue($this->createNotifier($client)->notify($article));
        $body = json_decode((string) $response->getRequestOptions()['body'], true);

        self::assertSame(['header', 'section', 'context', 'actions'], array_column($body['blocks'], 'type'));
        self::assertSame('Un chapeau en Markdown & sur deux lignes', $body['blocks'][1]['text']['text']);
        self::assertSame(':date: 14/02/2050', $body['blocks'][2]['elements'][0]['text']);
    }

    public function testTruncatesLongTitleAndSummary(): void
    {
        $response = new JsonMockResponse(['ok' => true]);
        $client = new MockHttpClient([$response]);

        $article = $this->createArticle();
        $article->titre = str_repeat('é', 200);
        $article->description = str_repeat('mot ', 100);

        self::assertTrue($this->createNotifier($client)->notify($article));
        $body = json_decode((string) $response->getRequestOptions()['body'], true);

        $header = $body['blocks'][0]['text']['text'];
        self::assertSame(150, mb_strlen((string) $header));
        self::assertStringEndsWith('…', $header);

        $summary = $body['blocks'][1]['text']['text'];
        self::assertLessThanOrEqual(300, mb_strlen((string) $summary));
        self::assertStringEndsWith('mot…', $summary);
    }

    public function testDoesNothingWithoutChannel(): void
    {
        $client = new MockHttpClient([]);

        self::assertFalse($this->createNotifier($client, '')->notify($this->createArticle()));
        self::assertSame(0, $client->getRequestsCount());
    }

    public function testThrowsOnSlackError(): void
    {
        $client = new MockHttpClient([new JsonMockResponse(['ok' => false, 'error' => 'not_in_channel'])]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('not_in_channel');

        $this->createNotifier($client)->notify($this->createArticle());
    }

    private function createNotifier(MockHttpClient $httpClient, string $channelId = 'C0GENERAL'): NewArticleNotifier
    {
        return new NewArticleNotifier(
            new MembresClient('xoxb-token', 'https://slack.test/api', $httpClient),
            new NewsResumeExtension(new Markdown()),
            new ArticleImageStorage($this->imageDirectory),
            $channelId,
        );
    }

    private function createArticle(): Article
    {
        $article = new Article();
        $article->id = 42;
        $article->titre = 'Le <Forum PHP> & vous';
        $article->raccourci = 'forum-php';
        $article->datePublication = new \DateTime('2050-02-14 10:00:00');

        return $article;
    }
}
