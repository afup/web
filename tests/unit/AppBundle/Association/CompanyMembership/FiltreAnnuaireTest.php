<?php

declare(strict_types=1);

namespace AppBundle\Tests\Association\CompanyMembership;

use AppBundle\Association\CompanyMembership\FiltreAnnuaire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\InputBag;

final class FiltreAnnuaireTest extends TestCase
{
    /**
     * @param array<string, string> $query
     */
    #[DataProvider('queries')]
    public function testFromQuery(array $query, FiltreAnnuaire $attendu): void
    {
        self::assertEquals($attendu, FiltreAnnuaire::fromQuery(new InputBag($query)));
    }

    /**
     * @return iterable<string, array{array<string, string>, FiltreAnnuaire}>
     */
    public static function queries(): iterable
    {
        yield 'sans filtre' => [[], new FiltreAnnuaire()];
        yield 'formations' => [['formations' => '1'], new FiltreAnnuaire(true)];
        yield 'formations et domaine' => [['formations' => '1', 'domaine' => 'securite'], new FiltreAnnuaire(true, 'securite')];
        yield 'domaine vide' => [['formations' => '1', 'domaine' => ' '], new FiltreAnnuaire(true)];
        yield 'domaine sans formations' => [['domaine' => 'securite'], new FiltreAnnuaire()];
        yield 'formations désactivé' => [['formations' => '0', 'domaine' => 'securite'], new FiltreAnnuaire()];
    }
}
