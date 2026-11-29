<?php

declare(strict_types=1);

namespace AppBundle\Tests\Slack;

use AppBundle\Slack\UsersClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class UsersClientTest extends TestCase
{
    public function testLoadPageSendsBearerAndNoTokenInUrl(): void
    {
        $response = new JsonMockResponse(['ok' => true, 'members' => []]);
        $client = new UsersClient('xoxb-token', 'https://slack.test/api', new MockHttpClient([$response]));

        $client->loadPage();

        self::assertSame('GET', $response->getRequestMethod());
        self::assertContains('Authorization: Bearer xoxb-token', $response->getRequestOptions()['headers']);
        self::assertStringStartsWith('https://slack.test/api/users.list?', $response->getRequestUrl());
        self::assertStringContainsString('limit=100', $response->getRequestUrl());
        self::assertStringNotContainsString('token=', $response->getRequestUrl());
        self::assertStringNotContainsString('xoxb-token', $response->getRequestUrl());
    }

    public function testLoadPageEncodesCursor(): void
    {
        $response = new JsonMockResponse(['ok' => true, 'members' => []]);
        $client = new UsersClient('xoxb-token', 'https://slack.test/api', new MockHttpClient([$response]));

        $client->loadPage('dXNlcjpVMDYx=');

        self::assertStringContainsString('cursor=dXNlcjpVMDYx%3D', $response->getRequestUrl());
    }

    public function testLoadPageWithoutCursorOmitsIt(): void
    {
        $response = new JsonMockResponse(['ok' => true, 'members' => []]);
        $client = new UsersClient('xoxb-token', 'https://slack.test/api', new MockHttpClient([$response]));

        $client->loadPage();

        self::assertStringNotContainsString('cursor', $response->getRequestUrl());
    }

    public function testLoadPageReturnsContent(): void
    {
        $content = [
            'ok' => true,
            'members' => [['name' => 'jdoe']],
            'response_metadata' => ['next_cursor' => 'abc'],
        ];
        $client = new UsersClient('xoxb-token', 'https://slack.test/api', new MockHttpClient([new JsonMockResponse($content)]));

        self::assertSame($content, $client->loadPage());
    }

    public function testLoadPageThrowsOnSlackError(): void
    {
        $client = new UsersClient('xoxb-token', 'https://slack.test/api', new MockHttpClient([
            new JsonMockResponse(['ok' => false, 'error' => 'invalid_auth']),
        ]));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('invalid_auth');

        $client->loadPage();
    }

    public function testLoadPageThrowsOnInvalidJson(): void
    {
        $client = new UsersClient('xoxb-token', 'https://slack.test/api', new MockHttpClient([
            new MockResponse('not json'),
        ]));

        $this->expectException(\RuntimeException::class);

        $client->loadPage();
    }

    public function testLoadPageThrowsOnHttpError(): void
    {
        $client = new UsersClient('xoxb-token', 'https://slack.test/api', new MockHttpClient([
            new MockResponse('', ['http_code' => 500]),
        ]));

        $this->expectException(\RuntimeException::class);

        $client->loadPage();
    }
}
