<?php

declare(strict_types=1);

namespace AppBundle\Payment;

use Symfony\Component\HttpFoundation\Request;

class PayboxResponseFactory
{
    private const array REQUIRED_KEYS = [
        'cmd',
        'transaction',
        'status',
        'total',
    ];

    public function __construct(private readonly PayboxSignatureVerifier $signatureVerifier) {}

    /**
     * Pour les pages de retour affichées à l'acheteur : un retour non signé n'est jamais un paiement réussi.
     */
    public function createForReturnPage(Request $request): PayboxResponse
    {
        try {
            return $this->createFromSignedRequest($request);
        } catch (PayboxInvalidSignatureException) {
            return PayboxResponse::unverified($request->query->getString('cmd'));
        }
    }

    /**
     * @throws PayboxInvalidSignatureException si la signature Paybox est absente ou invalide
     */
    public function createFromSignedRequest(Request $request): PayboxResponse
    {
        if (!$this->signatureVerifier->verify($request)) {
            throw new PayboxInvalidSignatureException();
        }

        foreach (self::REQUIRED_KEYS as $key) {
            if ($request->query->has($key) === false) {
                throw new \RuntimeException(sprintf('Required parameter "%s" not found', $key));
            }
        }
        $query = $request->query;

        return new PayboxResponse(
            $query->getString('cmd'),
            $query->getString('status'),
            $query->getInt('total'),
            $query->getString('autorisation'),
            $query->getString('transaction'),
        );
    }
}
