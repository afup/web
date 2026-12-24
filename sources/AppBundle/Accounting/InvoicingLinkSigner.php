<?php

declare(strict_types=1);

namespace AppBundle\Accounting;

use AppBundle\Accounting\Entity\Invoicing;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Génère et vérifie la référence signée donnant accès à la page publique d'une facture.
 *
 * La référence a la forme `<id>-<signature>`, la signature étant un HMAC-SHA256
 * de l'identifiant, encodé en base64url.
 */
final readonly class InvoicingLinkSigner
{
    private const string PREFIX = 'invoicing-link:';

    public function __construct(
        #[Autowire('%kernel.secret%')]
        private string $secret,
    ) {}

    public function sign(Invoicing $invoice): string
    {
        if (empty($invoice->numeroFacture)) {
            return '';
        }

        return $invoice->id . '-' . $this->computeSignature($invoice->id);
    }

    public function verify(string $ref): ?int
    {
        if (preg_match('/^([1-9]\d{0,17})-([A-Za-z0-9_-]+)$/D', $ref, $matches) !== 1) {
            return null;
        }

        $id = (int) $matches[1];

        if (!hash_equals($this->computeSignature($id), $matches[2])) {
            return null;
        }

        return $id;
    }

    private function computeSignature(int $id): string
    {
        $hmac = hash_hmac('sha256', self::PREFIX . $id, $this->secret, true);

        return rtrim(strtr(base64_encode($hmac), '+/', '-_'), '=');
    }
}
