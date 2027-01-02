<?php

declare(strict_types=1);

namespace Afup\Tests\Support\Payment;

use AppBundle\Payment\PayboxSignatureVerifier;
use Symfony\Component\HttpFoundation\Request;

/**
 * Accepte les retours signés par Paybox (préprod) et ceux simulés par les tests, signés avec une clé réservée aux tests.
 */
final class TestPayboxSignatureVerifier extends PayboxSignatureVerifier
{
    private const string PRIVATE_KEY_PATH = __DIR__ . '/paybox_test_private.pem';
    private const string PUBLIC_KEY_PATH = __DIR__ . '/paybox_test_public.pem';

    #[\Override]
    public function verify(Request $request): bool
    {
        return new PayboxSignatureVerifier(self::PUBLIC_KEY_PATH)->verify($request) || parent::verify($request);
    }

    /**
     * Ajoute à l'URL la signature de toute sa query string, comme le fait Paybox pour les retours navigateur.
     */
    public static function signUrl(string $url): string
    {
        $data = (string) parse_url($url, PHP_URL_QUERY);
        $privateKey = openssl_pkey_get_private('file://' . self::PRIVATE_KEY_PATH);

        if ($privateKey === false || !openssl_sign($data, $signature, $privateKey, OPENSSL_ALGO_SHA1)) {
            throw new \RuntimeException('Impossible de signer le retour Paybox simulé');
        }

        return $url . '&sign=' . rawurlencode(base64_encode((string) $signature));
    }
}
