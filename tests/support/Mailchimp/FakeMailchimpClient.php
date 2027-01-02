<?php

declare(strict_types=1);

namespace Afup\Tests\Support\Mailchimp;

use DrewM\MailChimp\MailChimp;

/**
 * Client Mailchimp sans appel réseau : enregistre les requêtes POST et répond le code HTTP choisi.
 */
final class FakeMailchimpClient extends MailChimp
{
    /** @var list<string> */
    public array $posts = [];

    public function __construct(public int $codeHttp = 204)
    {
        parent::__construct('fake-test');
    }

    /**
     * @param string $method
     * @param array<mixed> $args
     * @param int $timeout
     */
    #[\Override]
    public function post($method, $args = [], $timeout = self::TIMEOUT): bool
    {
        $this->posts[] = $method;

        return $this->success();
    }

    #[\Override]
    public function success(): bool
    {
        return $this->codeHttp >= 200 && $this->codeHttp < 300;
    }

    /**
     * @return array{headers: array{http_code: int}, body: null}
     */
    #[\Override]
    public function getLastResponse(): array
    {
        return ['headers' => ['http_code' => $this->codeHttp], 'body' => null];
    }
}
