<?php

declare(strict_types=1);

namespace AppBundle\IntegrationTests\Association\CompanyMembership;

use Afup\Tests\Support\IntegrationTestCase;
use AppBundle\Association\CompanyMembership\RattachementEntrepriseTracker;
use AppBundle\Association\Entity\RattachementEntreprise;
use AppBundle\Association\Entity\Repository\RattachementEntrepriseRepository;
use AppBundle\Association\Enum\OrigineRattachement;
use AppBundle\Association\Event\CompanyDeletedEvent;
use AppBundle\Association\Event\UserDeletedEvent;
use AppBundle\Association\Model\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class RattachementEntrepriseTrackerTest extends IntegrationTestCase
{
    private const int USER_ID = 1;
    private const int COMPANY_ID = 10;
    private const int OTHER_COMPANY_ID = 20;

    private RattachementEntrepriseRepository $repository;
    private MockClock $clock;
    private RattachementEntrepriseTracker $tracker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = self::getContainer()->get(RattachementEntrepriseRepository::class);
        $this->clock = new MockClock(new \DateTimeImmutable('2026-11-20 10:00:00'));
        $this->tracker = new RattachementEntrepriseTracker($this->repository, $this->clock);
    }

    /**
     * @return iterable<string, array{entreprises: list<int>, historique: list<array{int, string, ?string}>}>
     */
    public static function synchronisations(): iterable
    {
        yield 'rattacher ouvre un rattachement' => [
            'entreprises' => [self::COMPANY_ID],
            'historique' => [[self::COMPANY_ID, '2026-11-20 10:00:00', null]],
        ];

        yield 'entreprise inchangée : pas de nouvelle ligne' => [
            'entreprises' => [self::COMPANY_ID, self::COMPANY_ID],
            'historique' => [[self::COMPANY_ID, '2026-11-20 10:00:00', null]],
        ];

        yield 'détacher ferme le rattachement' => [
            'entreprises' => [self::COMPANY_ID, 0],
            'historique' => [[self::COMPANY_ID, '2026-11-20 10:00:00', '2027-11-20 10:00:00']],
        ];

        yield 'changer d\'entreprise ferme l\'ancien rattachement et ouvre le nouveau' => [
            'entreprises' => [self::COMPANY_ID, self::OTHER_COMPANY_ID],
            'historique' => [
                [self::COMPANY_ID, '2026-11-20 10:00:00', '2027-11-20 10:00:00'],
                [self::OTHER_COMPANY_ID, '2027-11-20 10:00:00', null],
            ],
        ];

        yield 'revenir dans la même entreprise ouvre un nouveau rattachement' => [
            'entreprises' => [self::COMPANY_ID, 0, self::COMPANY_ID],
            'historique' => [
                [self::COMPANY_ID, '2026-11-20 10:00:00', '2027-11-20 10:00:00'],
                [self::COMPANY_ID, '2028-11-20 10:00:00', null],
            ],
        ];

        yield 'sans entreprise : rien' => [
            'entreprises' => [0],
            'historique' => [],
        ];

        yield 'rattacher après une période sans entreprise' => [
            'entreprises' => [0, self::COMPANY_ID],
            'historique' => [[self::COMPANY_ID, '2027-11-20 10:00:00', null]],
        ];
    }

    /**
     * @param list<int>                             $entreprises
     * @param list<array{int, string, ?string}>     $historique
     */
    #[DataProvider('synchronisations')]
    public function testSynchronisation(array $entreprises, array $historique): void
    {
        foreach ($entreprises as $entreprise) {
            $this->tracker->synchronize($this->user($entreprise));
            $this->clock->modify('+1 year');
        }

        $this->assertHistorique($historique);
    }

    public function testUnRattachementSuiviEstMarqueSuivi(): void
    {
        $this->tracker->synchronize($this->user(self::COMPANY_ID));

        self::getContainer()->get('doctrine.orm.entity_manager')->clear();
        $rattachement = $this->repository->findCurrent(self::USER_ID);

        self::assertNotNull($rattachement);
        self::assertSame(OrigineRattachement::Suivi, $rattachement->origine);
    }

    public function testOublierUnePersonneSupprimeTousSesRattachements(): void
    {
        $this->tracker->synchronize($this->user(self::COMPANY_ID));
        $this->clock->modify('+1 year');
        $this->tracker->synchronize($this->user(self::OTHER_COMPANY_ID));

        $this->tracker->forget(self::USER_ID);

        $this->assertHistorique([]);
    }

    public function testOublierUnePersonneNeTouchePasAuxAutres(): void
    {
        $autre = new User()->setId(self::USER_ID + 1)->setCompanyId(self::COMPANY_ID);
        $this->tracker->synchronize($autre);

        $this->tracker->forget(self::USER_ID);

        self::getContainer()->get('doctrine.orm.entity_manager')->clear();
        self::assertNotNull($this->repository->findCurrent(self::USER_ID + 1));
    }

    public function testOublierUneEntrepriseSupprimeSesRattachementsSeulement(): void
    {
        $this->tracker->synchronize($this->user(self::COMPANY_ID));
        $this->clock->modify('+1 year');
        $this->tracker->synchronize($this->user(self::OTHER_COMPANY_ID));

        $this->tracker->forgetCompany(self::COMPANY_ID);

        $this->assertHistorique([[self::OTHER_COMPANY_ID, '2027-11-20 10:00:00', null]]);
    }

    /**
     * @return iterable<string, array{suppression: object}>
     */
    public static function suppressions(): iterable
    {
        yield 'personne supprimée' => ['suppression' => new UserDeletedEvent(self::USER_ID)];

        yield 'entreprise supprimée' => ['suppression' => new CompanyDeletedEvent(self::COMPANY_ID)];
    }

    #[DataProvider('suppressions')]
    public function testLaSuppressionEffaceLHistorique(object $suppression): void
    {
        $this->tracker->synchronize($this->user(self::COMPANY_ID));
        $this->tracker->synchronize($this->user(0));

        self::getContainer()->get(EventDispatcherInterface::class)->dispatch($suppression);

        $this->assertHistorique([]);
    }

    private function user(int $companyId): User
    {
        return new User()
            ->setId(self::USER_ID)
            ->setCompanyId($companyId);
    }

    /**
     * Rattachements de la personne testée, dans l'ordre d'écriture : [entreprise, début, fin].
     *
     * @param list<array{int, string, ?string}> $attendu
     */
    private function assertHistorique(array $attendu): void
    {
        self::getContainer()->get('doctrine.orm.entity_manager')->clear();

        self::assertSame($attendu, array_map(
            static fn(RattachementEntreprise $rattachement): array => [
                $rattachement->companyId,
                $rattachement->dateDebut->format('Y-m-d H:i:s'),
                $rattachement->dateFin?->format('Y-m-d H:i:s'),
            ],
            $this->repository->findBy(['userId' => self::USER_ID], ['id' => 'ASC']),
        ));
    }
}
