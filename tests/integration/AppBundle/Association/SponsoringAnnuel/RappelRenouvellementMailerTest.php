<?php

declare(strict_types=1);

namespace AppBundle\IntegrationTests\Association\SponsoringAnnuel;

use Afup\Tests\Support\IntegrationTestCase;
use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\SponsoringAnnuel;
use AppBundle\Association\Enum\NiveauSponsoring;
use AppBundle\Association\Enum\RappelRenouvellement;
use AppBundle\Association\SponsoringAnnuel\RappelRenouvellementMailer;
use AppBundle\Email\Mailer\Mailer;
use AppBundle\Email\Mailer\MailUser;
use AppBundle\Email\Mailer\Message;

final class RappelRenouvellementMailerTest extends IntegrationTestCase
{
    private ?Message $message = null;

    private string $contenu = '';

    public function testManagersReceiveTheReminderWithTheSponsorsTeamInCopy(): void
    {
        $this->mailer()->envoyer($this->sponsoring(), RappelRenouvellement::J45, [new MailUser('gestionnaire@afup.test', 'Gestion Naire')]);

        self::assertInstanceOf(Message::class, $this->message);
        self::assertSame("Votre sponsoring de l'AFUP se termine le 31/12/2026", $this->message->getSubject());
        self::assertSame('sponsors@afup.org', $this->message->getFrom()?->getEmail());
        self::assertSame(['gestionnaire@afup.test'], array_values(array_map(static fn(MailUser $user): string => $user->getEmail(), $this->message->getRecipients() ?? [])));
        self::assertSame(['sponsors@afup.org'], array_values(array_map(static fn(MailUser $user): string => $user->getEmail(), $this->message->getCc())));
        self::assertStringContainsString('Le sponsoring Or de Helios Aerospace se termine le 31/12/2026', $this->contenu);
        self::assertStringContainsString('https://afup.org/member/company/sponsoring', $this->contenu);
    }

    public function testWithoutManagerTheSponsorsTeamReceivesTheSecondReminder(): void
    {
        $this->mailer()->envoyer($this->sponsoring(), RappelRenouvellement::J20, []);

        self::assertInstanceOf(Message::class, $this->message);
        self::assertSame("Rappel : votre sponsoring de l'AFUP se termine le 31/12/2026", $this->message->getSubject());
        self::assertSame(['sponsors@afup.org'], array_values(array_map(static fn(MailUser $user): string => $user->getEmail(), $this->message->getRecipients() ?? [])));
        self::assertSame([], $this->message->getCc());
    }

    private function mailer(): RappelRenouvellementMailer
    {
        $mailer = $this->createStub(Mailer::class);
        $mailer
            ->method('sendTransactional')
            ->willReturnCallback(function (Message $message, string $contenu): bool {
                $this->message = $message;
                $this->contenu = $contenu;

                return true;
            });

        self::getContainer()->set(Mailer::class, $mailer);

        return self::getContainer()->get(RappelRenouvellementMailer::class);
    }

    private function sponsoring(): SponsoringAnnuel
    {
        $entreprise = new CompanyMember();
        $entreprise->companyName = 'Helios Aerospace';

        return new SponsoringAnnuel($entreprise, NiveauSponsoring::Or, new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31'));
    }
}
