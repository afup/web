<?php

declare(strict_types=1);

namespace AppBundle\Tests\Accounting;

use AppBundle\Accounting\Entity\Invoicing;
use AppBundle\Accounting\InvoicingLinkSigner;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InvoicingLinkSignerTest extends TestCase
{
    private InvoicingLinkSigner $signer;

    protected function setUp(): void
    {
        $this->signer = new InvoicingLinkSigner('test-secret');
    }

    public function testSignAndVerify(): void
    {
        $ref = $this->signer->sign($this->createInvoice(42));

        self::assertMatchesRegularExpression('/^42-[A-Za-z0-9_-]{43}$/', $ref);
        self::assertSame(42, $this->signer->verify($ref));
    }

    public function testSignWithoutInvoiceNumberReturnsEmptyString(): void
    {
        self::assertSame('', $this->signer->sign($this->createInvoice(42, null)));
        self::assertSame('', $this->signer->sign($this->createInvoice(42, '')));
    }

    public function testSignatureDependsOnSecret(): void
    {
        $ref = new InvoicingLinkSigner('another-secret')->sign($this->createInvoice(42));

        self::assertNull($this->signer->verify($ref));
    }

    public function testTamperedRefIsRejected(): void
    {
        $ref = $this->signer->sign($this->createInvoice(42));
        [, $signature] = explode('-', $ref, 2);

        self::assertNull($this->signer->verify('43-' . $signature));
        self::assertNull($this->signer->verify('042-' . $signature));
        self::assertNull($this->signer->verify(substr($ref, 0, -1)));
        self::assertNull($this->signer->verify($ref . "\n"));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidRefProvider(): iterable
    {
        yield 'empty' => [''];
        yield 'id only' => ['42'];
        yield 'legacy base64 ref' => ['Zm9v/YmF+yMT='];
    }

    #[DataProvider('invalidRefProvider')]
    public function testInvalidRefIsRejected(string $ref): void
    {
        self::assertNull($this->signer->verify($ref));
    }

    private function createInvoice(int $id, ?string $invoiceNumber = '2026-1'): Invoicing
    {
        $invoice = new Invoicing();
        $invoice->id = $id;
        $invoice->numeroFacture = $invoiceNumber;

        return $invoice;
    }
}
