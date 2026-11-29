<?php

declare(strict_types=1);

namespace AppBundle\Slack;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Client de l'API Web Slack pour lister les utilisateurs de l'espace de travail "Slack Membres".
 */
final readonly class UsersClient
{
    public const string USER_LIST_API = '/users.list';

    public function __construct(
        #[Autowire(env: 'SLACK_MEMBRE_TOKEN')]
        private string $token,
        #[Autowire(env: 'SLACK_API_URL')]
        private string $apiBaseUrl,
        private HttpClientInterface $httpClient,
    ) {}

    /**
     * Retourne une page d'utilisateurs Slack.
     *
     * @param string $cursor curseur pour obtenir la page suivante des utilisateurs Slack
     *
     * @return array{ok: true, members?: list<array<string, mixed>>, response_metadata?: array{next_cursor?: string}}
     *
     * @throws \RuntimeException
     */
    public function loadPage(string $cursor = ''): array
    {
        try {
            $response = $this->httpClient->request('GET', $this->apiBaseUrl . self::USER_LIST_API, [
                'auth_bearer' => $this->token,
                'query' => array_filter(['limit' => 100, 'cursor' => $cursor], static fn(int|string $value): bool => $value !== ''),
                'timeout' => 10,
            ]);

            /** @var array{ok?: bool, error?: string, members?: list<array<string, mixed>>, response_metadata?: array{next_cursor?: string}} $content */
            $content = $response->toArray();
        } catch (ExceptionInterface $e) {
            throw new \RuntimeException("Erreur lors de l'appel à l'API Slack : " . $e->getMessage(), previous: $e);
        }

        if (($content['ok'] ?? false) !== true) {
            throw new \RuntimeException(sprintf(
                "Erreur sur le retour de l'appel slack : %s",
                $content['error'] ?? 'réponse inattendue',
            ));
        }

        return $content;
    }
}
