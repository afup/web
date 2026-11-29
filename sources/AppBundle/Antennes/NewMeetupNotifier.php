<?php

declare(strict_types=1);

namespace AppBundle\Antennes;

use AppBundle\Antennes\Entity\Antenne;
use AppBundle\Event\Entity\Meetup;
use AppBundle\Slack\MembresClient;

/**
 * Annonce un nouveau meetup sur le canal Slack Membres de son antenne.
 */
final readonly class NewMeetupNotifier
{
    public function __construct(private MembresClient $membresClient) {}

    /**
     * @return bool false si l'antenne n'a pas de canal Slack Membres configuré
     *
     * @throws \RuntimeException si l'envoi du message Slack échoue
     */
    public function notify(Meetup $meetup, Antenne $antenne): bool
    {
        if ($antenne->slackMembresIdCanal === null || $antenne->slackMembresIdCanal === '') {
            return false;
        }

        $url = $meetup->getUrl($antenne);

        $this->membresClient->postMessage(
            $antenne->slackMembresIdCanal,
            $this->buildText($meetup, $antenne, $url),
            $this->buildBlocks($meetup, $antenne, $url),
        );

        return true;
    }

    private function buildText(Meetup $meetup, Antenne $antenne, string $url): string
    {
        return sprintf(
            'Nouveau meetup AFUP %s : %s, le %s – %s',
            $antenne->libelle,
            $meetup->titre ?? 'Meetup',
            $this->formatDate($meetup->date),
            $url,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildBlocks(Meetup $meetup, Antenne $antenne, string $url): array
    {
        $lines = [
            sprintf(':tada: Nouveau meetup AFUP %s', $this->escape($antenne->libelle)),
            sprintf('*<%s|%s>*', $url, $this->escape($meetup->titre ?? 'Meetup')),
            sprintf(':date: %s', $this->formatDate($meetup->date)),
        ];

        if ($meetup->lieu !== null && $meetup->lieu !== '') {
            $lines[] = sprintf(':round_pushpin: %s', $this->escape($meetup->lieu));
        }

        $section = [
            'type' => 'section',
            'text' => [
                'type' => 'mrkdwn',
                'text' => implode("\n", $lines),
            ],
        ];

        if ($meetup->photoUrl !== null && $meetup->photoUrl !== '') {
            $section['accessory'] = [
                'type' => 'image',
                'image_url' => $meetup->photoUrl,
                'alt_text' => $meetup->titre ?? 'Meetup',
            ];
        }

        return [
            $section,
            [
                'type' => 'actions',
                'elements' => [
                    [
                        'type' => 'button',
                        'text' => ['type' => 'plain_text', 'text' => 'S\'inscrire sur Meetup'],
                        'url' => $url,
                    ],
                ],
            ],
        ];
    }

    private function formatDate(\DateTimeImmutable $date): string
    {
        return $date->format('d/m/Y à H\hi');
    }

    private function escape(string $text): string
    {
        return str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $text);
    }
}
