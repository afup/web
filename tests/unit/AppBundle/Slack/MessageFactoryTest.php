<?php

declare(strict_types=1);

namespace AppBundle\Tests\Slack;

use AppBundle\Slack\Enum\MemberCheckReason;
use AppBundle\Slack\MessageFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Translation\Translator;

final class MessageFactoryTest extends TestCase
{
    private const string CHECK_URL = 'https://afup.org/admin/slackmembers/check';
    private const string ADMIN_URL = 'https://afup-membres.slack.com/admin';

    public function testCreateMessageForMemberNotification(): void
    {
        $results = [
            $this->checkResult('expired1@example.com', MemberCheckReason::Expired),
            $this->checkResult('expired2@example.com', MemberCheckReason::Expired),
            $this->checkResult('nosub@example.com', MemberCheckReason::NoSubscription),
            $this->checkResult('unknown@example.com', MemberCheckReason::NotFound),
        ];

        $message = $this->createFactory()->createMessageForMemberNotification($results);

        self::assertSame('bureau', $message->getChannel());
        self::assertSame('Slack membres', $message->getUsername());
        self::assertSame([], $message->getAttachments());

        $text = $message->getText();
        self::assertNotNull($text);
        self::assertStringContainsString('4 membre(s)', $text);
        self::assertStringContainsString(self::CHECK_URL, $text);

        $blocks = $message->getBlocks();
        self::assertSame(['header', 'context', 'section', 'actions'], array_column($blocks, 'type'));

        self::assertSame('plain_text', $blocks[0]['text']['type']);
        self::assertStringContainsString('4 membre(s)', $blocks[0]['text']['text']);

        $expectedCounts = [
            MemberCheckReason::Expired->value => 2,
            MemberCheckReason::NoSubscription->value => 1,
            MemberCheckReason::NotFound->value => 1,
        ];
        $expectedFields = [];
        foreach (MemberCheckReason::cases() as $reason) {
            $expectedFields[] = [
                'type' => 'mrkdwn',
                'text' => sprintf("*%s*\n%d", $reason->label(), $expectedCounts[$reason->value]),
            ];
        }
        self::assertSame($expectedFields, $blocks[2]['fields']);

        $buttons = $blocks[3]['elements'];
        self::assertCount(2, $buttons);
        self::assertSame('button', $buttons[0]['type']);
        self::assertSame(self::CHECK_URL, $buttons[0]['url']);
        self::assertSame('primary', $buttons[0]['style']);
        self::assertSame('button', $buttons[1]['type']);
        self::assertSame(self::ADMIN_URL, $buttons[1]['url']);
        self::assertArrayNotHasKey('style', $buttons[1]);
    }

    public function testEveryReasonIsListedEvenWithoutMembers(): void
    {
        $message = $this->createFactory()->createMessageForMemberNotification([
            $this->checkResult('unknown@example.com', MemberCheckReason::NotFound),
        ]);

        $fields = $message->getBlocks()[2]['fields'];

        self::assertCount(count(MemberCheckReason::cases()), $fields);
        self::assertSame(sprintf("*%s*\n0", MemberCheckReason::Expired->label()), $fields[0]['text']);
        self::assertSame(sprintf("*%s*\n0", MemberCheckReason::NoSubscription->label()), $fields[1]['text']);
        self::assertSame(sprintf("*%s*\n1", MemberCheckReason::NotFound->label()), $fields[2]['text']);
    }

    public function testSerializedPayloadContainsNoPersonalData(): void
    {
        $message = $this->createFactory()->createMessageForMemberNotification([
            $this->checkResult('jane.doe@example.com', MemberCheckReason::Expired),
        ]);

        $json = json_encode($message, JSON_THROW_ON_ERROR);

        self::assertStringNotContainsString('jane', $json);
        self::assertStringNotContainsString('example.com', $json);
        self::assertStringNotContainsString('slack_email', $json);
        self::assertStringContainsString('"blocks":[{"type":"header"', $json);
    }

    private function createFactory(): MessageFactory
    {
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator
            ->method('generate')
            ->willReturnMap([['admin_slack_members_check', [], UrlGeneratorInterface::ABSOLUTE_URL, self::CHECK_URL]]);

        return new MessageFactory(new Translator('fr'), $urlGenerator);
    }

    /**
     * @return array{slack_username: string, slack_realname: string, slack_email: string, user_found: bool, afup_last_subscription: null, afup_user_id: null, reason: MemberCheckReason}
     */
    private function checkResult(string $email, MemberCheckReason $reason): array
    {
        return [
            'slack_username' => strstr($email, '@', true),
            'slack_realname' => strstr($email, '@', true),
            'slack_email' => $email,
            'user_found' => $reason !== MemberCheckReason::NotFound,
            'afup_last_subscription' => null,
            'afup_user_id' => null,
            'reason' => $reason,
        ];
    }
}
