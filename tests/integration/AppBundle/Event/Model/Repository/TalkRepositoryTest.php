<?php

declare(strict_types=1);

namespace AppBundle\IntegrationTests\Event\Model\Repository;

use Afup\Tests\Support\IntegrationTestCase;
use AppBundle\Event\Model\Event;
use AppBundle\Event\Model\Repository\TalkRepository;
use AppBundle\Event\Model\TalkAggregate;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;

final class TalkRepositoryTest extends IntegrationTestCase
{
    private TalkRepository $talkRepository;
    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->talkRepository = self::getContainer()->get(TalkRepository::class);
        $connection = self::getContainer()->get(Connection::class);

        $connection->insert('afup_forum', ['id' => 1, 'titre' => 'Forum PHP 2019', 'path' => 'forumphp2019', 'date_debut' => '2019-10-24', 'date_fin' => '2019-10-25', 'nb_places' => 100]);
        $this->event = new Event()->setId(1);

        // Ordre de soumission inverse de l'ordre alphabétique des titres
        $connection->insert('afup_sessions', ['session_id' => 10, 'id_forum' => 1, 'date_soumission' => '2019-01-01', 'titre' => 'Cerise', 'abstract' => '', 'genre' => 1, 'plannifie' => 0]);
        $connection->insert('afup_sessions', ['session_id' => 20, 'id_forum' => 1, 'date_soumission' => '2019-01-02', 'titre' => 'Banane', 'abstract' => '', 'genre' => 1, 'plannifie' => 0]);
        $connection->insert('afup_sessions', ['session_id' => 30, 'id_forum' => 1, 'date_soumission' => '2019-01-03', 'titre' => 'Abricot', 'abstract' => '', 'genre' => 1, 'plannifie' => 0]);
    }

    public function testSortsByWhitelistedKeyAndDirection(): void
    {
        self::assertSame([10, 20, 30], $this->talkIds($this->talkRepository->getByEventWithSpeakersAndVotes($this->event)));
        self::assertSame([30, 20, 10], $this->talkIds($this->talkRepository->getByEventWithSpeakersAndVotes($this->event, sortKey: 'talk.date_soumission', sortDirection: 'desc')));
        self::assertSame([30, 20, 10], $this->talkIds($this->talkRepository->getByEventWithSpeakersAndVotes($this->event, sortKey: 'talk.titre', sortDirection: 'asc')));
        self::assertSame([10, 20, 30], $this->talkIds($this->talkRepository->getByEventWithSpeakersAndVotes($this->event, sortKey: 'talk.titre', sortDirection: 'DESC')));
    }

    /**
     * @return iterable<string, array{?string, ?string, list<int>}>
     */
    public static function maliciousSortProvider(): iterable
    {
        yield 'clé injectée' => ['(SELECT SLEEP(5))', 'asc', [10, 20, 30]];
        yield 'clé avec requête empilée' => ['talk.titre; DROP TABLE afup_sessions; --', 'asc', [10, 20, 30]];
        yield 'colonne hors liste blanche' => ['talk.session_id', 'desc', [30, 20, 10]];
        yield 'direction injectée' => ['talk.titre', 'ASC, (SELECT SLEEP(5))', [30, 20, 10]];
        yield 'clé et direction nulles' => [null, null, [10, 20, 30]];
    }

    /**
     * @param list<int> $expectedIds
     */
    #[DataProvider('maliciousSortProvider')]
    public function testUnknownSortFallsBackToDefault(?string $sortKey, ?string $sortDirection, array $expectedIds): void
    {
        $talks = $this->talkRepository->getByEventWithSpeakersAndVotes($this->event, sortKey: $sortKey, sortDirection: $sortDirection);

        self::assertSame($expectedIds, $this->talkIds($talks));
    }

    /**
     * @param array<TalkAggregate> $talks
     * @return list<int>
     */
    private function talkIds(array $talks): array
    {
        return array_values(array_map(static fn(TalkAggregate $talk): int => (int) $talk->talk->getId(), $talks));
    }
}
