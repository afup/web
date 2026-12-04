<?php

declare(strict_types=1);

namespace AppBundle\Site;

use AppBundle\Site\Entity\Article;
use AppBundle\Slack\MembresClient;
use AppBundle\Twig\NewsResumeExtension;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\String\TruncateMode;

use function Symfony\Component\String\u;

/**
 * Annonce une nouvelle actualité du blog sur le canal général du Slack Membres.
 */
final readonly class NewArticleNotifier
{
    public const string BASE_URL = 'https://afup.org';

    // Longueur maximale d'un bloc « header » imposée par Slack
    private const int HEADER_MAX_LENGTH = 150;
    private const int SUMMARY_MAX_LENGTH = 300;

    public function __construct(
        private MembresClient $membresClient,
        private NewsResumeExtension $newsResume,
        private ArticleImageStorage $articleImageStorage,
        #[Autowire(env: 'SLACK_MEMBRE_CANAL_GENERAL')]
        private string $channelId,
    ) {}

    /**
     * @return bool false si le canal général n'est pas configuré
     *
     * @throws \RuntimeException si l'envoi du message Slack échoue
     */
    public function notify(Article $article): bool
    {
        if ($this->channelId === '') {
            return false;
        }

        $url = self::BASE_URL . '/news/' . $article->getSlug();

        // Le texte de repli (notifications) est interprété comme du mrkdwn : il faut l'échapper
        $this->membresClient->postMessage(
            $this->channelId,
            sprintf('Nouvel article sur le blog AFUP : %s – %s', $this->escape($this->getTitle($article)), $url),
            $this->buildBlocks($article, $url),
        );

        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildBlocks(Article $article, string $url): array
    {
        $title = $this->getTitle($article);

        $blocks = [
            [
                'type' => 'header',
                'text' => [
                    'type' => 'plain_text',
                    'text' => u(':newspaper: ' . $title)->truncate(self::HEADER_MAX_LENGTH, '…')->toString(),
                    'emoji' => true,
                ],
            ],
        ];

        $summary = $this->getSummary($article);
        if ($summary !== '') {
            // plain_text : le résumé n'est jamais interprété comme du mrkdwn
            $blocks[] = [
                'type' => 'section',
                'text' => ['type' => 'plain_text', 'text' => $summary, 'emoji' => true],
            ];
        }

        $imagePath = $this->articleImageStorage->getUrl($article);
        if ($imagePath !== null) {
            $blocks[] = [
                'type' => 'image',
                'image_url' => self::BASE_URL . $imagePath,
                'alt_text' => $title,
            ];
        }

        $context = [];
        if ($article->datePublication instanceof \DateTimeInterface) {
            $context[] = ':date: ' . $article->datePublication->format('d/m/Y');
        }
        if ($article->theme !== null) {
            $context[] = $this->escape($article->theme->label());
        }

        if ($context !== []) {
            $blocks[] = [
                'type' => 'context',
                'elements' => [
                    ['type' => 'mrkdwn', 'text' => implode(' · ', $context)],
                ],
            ];
        }

        $blocks[] = [
            'type' => 'actions',
            'elements' => [
                [
                    'type' => 'button',
                    'text' => ['type' => 'plain_text', 'text' => 'Lire l\'article'],
                    'url' => $url,
                    'style' => 'primary',
                ],
            ],
        ];

        return $blocks;
    }

    private function getTitle(Article $article): string
    {
        $title = trim((string) $article->titre);

        return $title !== '' ? $title : 'Nouvel article';
    }

    private function getSummary(Article $article): string
    {
        $summary = trim((string) $article->description);
        if ($summary === '') {
            $summary = $this->newsResume->resume($article);
        }

        return u($summary)
            ->truncate(self::SUMMARY_MAX_LENGTH, '…', TruncateMode::WordBefore)
            ->toString();
    }

    private function escape(string $text): string
    {
        return str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $text);
    }
}
