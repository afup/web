<?php

declare(strict_types=1);

namespace AppBundle\Tests\Email;

use AppBundle\Email\Emails;
use AppBundle\Email\Mailer\Mailer;
use AppBundle\Email\Mailer\MailUser;
use AppBundle\Event\Model\Event;
use AppBundle\Rgpd\AnonymisationBilletsEtConferences;
use PHPUnit\Framework\TestCase;

final class EmailsTest extends TestCase
{
    public function testUneInscriptionEffaceeNeRecoitPasDEmail(): void
    {
        $mailer = $this->createMock(Mailer::class);
        $mailer->expects(self::never())->method('send');
        $email = AnonymisationBilletsEtConferences::emailPour(AnonymisationBilletsEtConferences::alias());

        new Emails($mailer)->sendInscription(new Event(), new MailUser($email, 'Compte supprimé'));
    }
}
