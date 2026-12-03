<?php

declare(strict_types=1);

namespace AppBundle\Tests\Slack;

use AppBundle\Slack\Attachment;
use AppBundle\Slack\Field;
use AppBundle\Slack\Message;
use PHPUnit\Framework\TestCase;

final class MessageTest extends TestCase
{
    public function testJsonOmitsNullValuesAndKeepsEmptyLists(): void
    {
        $message = new Message()
            ->setChannel('bureau')
            ->addAttachment(
                new Attachment()
                    ->setTitle('a1')
                    ->addField(new Field()->setTitle('f1')),
            )
            ->addAttachment(new Attachment());

        self::assertSame(
            '{"channel":"bureau","attachments":[{"title":"a1","fields":[{"title":"f1","short":true}],"mrkdwn_in":[]},{"fields":[],"mrkdwn_in":[]}]}',
            json_encode($message, JSON_THROW_ON_ERROR),
        );
    }
}
