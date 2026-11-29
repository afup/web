<?php

declare(strict_types=1);

namespace AppBundle\Tests\Slack;

use AppBundle\Association\Model\Repository\UserRepository;
use AppBundle\Slack\UsersChecker;
use AppBundle\Slack\UsersClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;

final class UsersCheckerTest extends TestCase
{
    public function testCheckUsersValidityFollowsPagination(): void
    {
        $page1 = new JsonMockResponse([
            'ok' => true,
            'members' => [self::member('alice')],
            'response_metadata' => ['next_cursor' => 'dXNlcjpVMDYx='],
        ]);
        $page2 = new JsonMockResponse([
            'ok' => true,
            'members' => [self::member('bob')],
            'response_metadata' => ['next_cursor' => ''],
        ]);

        $userRepository = $this->createStub(UserRepository::class);
        $userRepository->method('loadUserByEmailOrAlternateEmail')->willThrowException(new UserNotFoundException());

        $checker = new UsersChecker(
            new UsersClient('xoxb-token', 'https://slack.test/api', new MockHttpClient([$page1, $page2])),
            $userRepository,
        );

        $results = $checker->checkUsersValidity();

        self::assertSame(['alice', 'bob'], array_column($results, 'slack_username'));
        self::assertStringNotContainsString('cursor', $page1->getRequestUrl());
        self::assertStringContainsString('cursor=dXNlcjpVMDYx%3D', $page2->getRequestUrl());
    }

    public function testCheckUsersValidityStopsWithoutResponseMetadata(): void
    {
        $userRepository = $this->createMock(UserRepository::class);
        $userRepository->expects(self::never())->method('loadUserByEmailOrAlternateEmail');

        $checker = new UsersChecker(
            new UsersClient('xoxb-token', 'https://slack.test/api', new MockHttpClient([
                new JsonMockResponse(['ok' => true, 'members' => []]),
            ])),
            $userRepository,
        );

        self::assertSame([], $checker->checkUsersValidity());
    }

    /**
     * @return array<string, mixed>
     */
    private static function member(string $name): array
    {
        return [
            'name' => $name,
            'real_name' => ucfirst($name),
            'deleted' => false,
            'is_admin' => false,
            'profile' => ['email' => $name . '@example.com'],
        ];
    }
}
