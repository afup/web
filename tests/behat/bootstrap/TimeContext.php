<?php

declare(strict_types=1);

namespace Afup\Tests\Behat\Bootstrap;

use Afup\Tests\Support\TimeMocker;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Transformation\Transform;
use DateTimeImmutable;
use DateTimeInterface;

trait TimeContext
{
    private TimeMocker $timeMocker;

    private function initTimeContext(): void
    {
        $this->timeMocker = new TimeMocker();
    }

    #[BeforeScenario]
    public function clearTestClock(): void
    {
        $this->timeMocker->clearCurrentDateMock();
    }

    #[Given('/^the current date is "(?P<date>[^"]*)"$/')]
    public function theCurrentDateIs(string $date): void
    {
        $this->timeMocker->setCurrentDateMock($date);
    }

    /**
     * Les données de test suivent l'année en cours : {annee}, {annee-1} et {annee_courte} (sur deux chiffres)
     * évitent d'écrire l'année en dur dans les scénarios.
     */
    #[Transform('/^(.*\{annee.*)$/s')]
    public function remplacerAnnees(string $texte): string
    {
        $annee = (int) date('Y');

        return strtr($texte, [
            '{annee}' => (string) $annee,
            '{annee-1}' => (string) ($annee - 1),
            '{annee_courte}' => date('y'),
        ]);
    }

    #[Then('the response should contain date :arg1')]
    #[Then('the response should contain date :arg1 with format :arg2')]
    public function responseShouldContainsDate(string $datetimeFormat, string $withFormat = DateTimeInterface::ATOM): void
    {
        $this->minkContext->assertResponseContains(new DateTimeImmutable($datetimeFormat)->format($withFormat));
    }
}
