<?php

declare(strict_types=1);

namespace AppBundle\Tests\Association\CompanyMembership;

use AppBundle\Association\CompanyMembership\FiltreAnnuaire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FiltreAnnuaireTest extends TestCase
{
    #[DataProvider('parametres')]
    public function testFromQueryParameters(?bool $formations, ?string $domaine, FiltreAnnuaire $attendu): void
    {
        self::assertEquals($attendu, FiltreAnnuaire::fromQueryParameters($formations, $domaine));
    }

    /**
     * @return iterable<string, array{?bool, ?string, FiltreAnnuaire}>
     */
    public static function parametres(): iterable
    {
        yield 'sans filtre' => [null, null, new FiltreAnnuaire()];
        yield 'formations' => [true, null, new FiltreAnnuaire(true)];
        yield 'formations et domaine' => [true, 'securite', new FiltreAnnuaire(true, 'securite')];
        yield 'domaine vide' => [true, ' ', new FiltreAnnuaire(true)];
        yield 'domaine sans formations' => [null, 'securite', new FiltreAnnuaire()];
        yield 'formations désactivé' => [false, 'securite', new FiltreAnnuaire()];
    }
}
