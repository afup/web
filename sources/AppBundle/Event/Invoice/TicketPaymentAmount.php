<?php

declare(strict_types=1);

namespace AppBundle\Event\Invoice;

use Afup\Site\Utils\Utils;
use Afup\Site\Utils\Vat;
use AppBundle\Event\Model\Event;
use AppBundle\Event\Model\Invoice;

/**
 * Montant TTC à régler pour une facture de billetterie, tel qu'il est demandé au paiement.
 */
final class TicketPaymentAmount
{
    public static function forInvoice(Event $event, Invoice $invoice): float
    {
        $amount = (float) $invoice->getAmount();
        if (false === $event->hasPricesDefinedWithVat()) {
            $amount = Vat::getRoundedWithVatPriceFromPriceWithoutVat($amount, Utils::TICKETING_VAT_RATE);
        }

        return $amount;
    }
}
