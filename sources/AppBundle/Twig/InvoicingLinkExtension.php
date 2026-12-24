<?php

declare(strict_types=1);

namespace AppBundle\Twig;

use AppBundle\Accounting\Entity\Invoicing;
use AppBundle\Accounting\InvoicingLinkSigner;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class InvoicingLinkExtension extends AbstractExtension
{
    public function __construct(private readonly InvoicingLinkSigner $linkSigner) {}

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('invoicing_payment_ref', fn(Invoicing $invoice): string => $this->linkSigner->sign($invoice)),
        ];
    }
}
