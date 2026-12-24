<?php

declare(strict_types=1);

namespace AppBundle\Tests\MembershipFee;

use AppBundle\Controller\Admin\Membership\MembershipFeePayment;
use AppBundle\MembershipFee\Entity\Cotisation;
use AppBundle\MembershipFee\MembershipFeeService;
use AppBundle\MembershipFee\OnlinePaymentHandler;
use PHPUnit\Framework\TestCase;

final class OnlinePaymentHandlerTest extends TestCase
{
    public function testInvoicePaymentWithExpectedAmountIsRecorded(): void
    {
        $service = $this->createMock(MembershipFeeService::class);
        $service->expects(self::once())->method('getByInvoice')->with('COTIS-2026-42')->willReturn($this->createCotisation(180.0));
        $service->expects(self::once())
            ->method('updatePayment')
            ->with(42, MembershipFeePayment::OnlinePayment, 'autorisation : XXXXXX / transaction : 600123')
            ->willReturn(true);

        self::assertTrue(new OnlinePaymentHandler($service)->validerReglementEnLigne('FCOTIS-2026-42', 180.0, 'XXXXXX', '600123'));
    }

    public function testInvoicePaymentWithMismatchingAmountIsIgnored(): void
    {
        $service = $this->createMock(MembershipFeeService::class);
        $service->method('getByInvoice')->willReturn($this->createCotisation(180.0));
        $service->expects(self::never())->method('updatePayment');

        self::assertFalse(new OnlinePaymentHandler($service)->validerReglementEnLigne('FCOTIS-2026-42', 1.0, 'XXXXXX', '600123'));
    }

    public function testInvoicePaymentForUnknownInvoiceIsIgnored(): void
    {
        $service = $this->createMock(MembershipFeeService::class);
        $service->method('getByInvoice')->willReturn(null);
        $service->expects(self::never())->method('updatePayment');

        self::assertFalse(new OnlinePaymentHandler($service)->validerReglementEnLigne('FCOTIS-2026-42', 180.0, 'XXXXXX', '600123'));
    }

    private function createCotisation(float $montant): Cotisation
    {
        $cotisation = new Cotisation();
        $cotisation->id = 42;
        $cotisation->montant = $montant;

        return $cotisation;
    }
}
