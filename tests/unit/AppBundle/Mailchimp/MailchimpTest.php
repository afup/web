<?php

declare(strict_types=1);

namespace AppBundle\Tests\Mailchimp;

use Afup\Tests\Support\Mailchimp\FakeMailchimpClient;
use AppBundle\Mailchimp\Mailchimp;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class MailchimpTest extends TestCase
{
    #[TestWith([204])]
    #[TestWith([404], 'contact inconnu : il n\'y a rien à supprimer')]
    public function testDeletePermanently(int $codeHttp): void
    {
        $client = new FakeMailchimpClient($codeHttp);

        new Mailchimp($client)->deletePermanently('maliste', 'Paul@Example.com');

        self::assertSame(
            ['lists/maliste/members/' . md5('paul@example.com') . '/actions/delete-permanent'],
            $client->posts,
        );
    }

    #[TestWith([0], 'réseau indisponible')]
    #[TestWith([500])]
    public function testDeletePermanentlyFailureDoesNotExposeTheAddress(int $codeHttp): void
    {
        try {
            new Mailchimp(new FakeMailchimpClient($codeHttp))->deletePermanently('maliste', 'paul@example.com');
        } catch (\RuntimeException $e) {
            self::assertSame($codeHttp, $e->getCode());
            self::assertStringNotContainsString('paul', $e->getMessage());

            return;
        }

        self::fail('Une exception était attendue.');
    }
}
