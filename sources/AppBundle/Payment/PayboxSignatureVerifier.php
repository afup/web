<?php

declare(strict_types=1);

namespace AppBundle\Payment;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;

/**
 * Vérifie la signature RSA (variable "K" de PBX_RETOUR) des retours Paybox.
 *
 * Les données signées sont la query string brute, telle que reçue, jusqu'au paramètre "sign"
 * (qui doit être le dernier). La signature est URL-encodée puis encodée en base64.
 *
 * @see https://docs.verifone.com/paybox/modules-de-paiement/guide-dintegration/solution-paybox-system/gestion-de-la-reponse
 */
class PayboxSignatureVerifier
{
    private const string SIGN_PARAMETER = '&sign=';

    public function __construct(
        #[Autowire('%paybox_public_key_path%')]
        private readonly string $publicKeyPath,
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {}

    public function verify(Request $request): bool
    {
        // On ne passe pas par Request::getQueryString() qui normalise et trie les paramètres
        $queryString = $request->server->getString('QUERY_STRING');

        $position = strrpos($queryString, self::SIGN_PARAMETER);
        if ($position === false) {
            $this->logger->warning('Paybox: signature absente du retour de paiement');

            return false;
        }
        $data = substr($queryString, 0, $position);
        $encodedSignature = substr($queryString, $position + strlen(self::SIGN_PARAMETER));

        $signature = base64_decode(rawurldecode($encodedSignature), true);
        if ($signature === false || $signature === '') {
            $this->logger->warning('Paybox: signature illisible dans le retour de paiement');

            return false;
        }

        $publicKey = openssl_pkey_get_public('file://' . $this->publicKeyPath);
        if ($publicKey === false) {
            $this->logger->warning('Paybox: impossible de lire la clé publique', ['path' => $this->publicKeyPath]);

            return false;
        }

        if (openssl_verify($data, $signature, $publicKey, OPENSSL_ALGO_SHA1) !== 1) {
            $this->logger->warning('Paybox: signature invalide pour le retour de paiement');

            return false;
        }

        return true;
    }
}
