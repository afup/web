<?php

declare(strict_types=1);

namespace AppBundle\Tests\Payment;

use AppBundle\Payment\PayboxSignatureVerifier;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class PayboxSignatureVerifierTest extends TestCase
{
    private const string DATA = 'total=25000&cmd=REF-123&autorisation=XXXXXX&transaction=600123&status=00000';

    private static \OpenSSLAsymmetricKey $privateKey;
    private static string $publicKeyPath;

    public static function setUpBeforeClass(): void
    {
        $privateKey = openssl_pkey_new(['private_key_bits' => 1024, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        self::assertInstanceOf(\OpenSSLAsymmetricKey::class, $privateKey);
        self::$privateKey = $privateKey;

        $details = openssl_pkey_get_details($privateKey);
        self::assertIsArray($details);

        $path = tempnam(sys_get_temp_dir(), 'paybox_pubkey_');
        self::assertIsString($path);
        file_put_contents($path, $details['key']);
        self::$publicKeyPath = $path;
    }

    public static function tearDownAfterClass(): void
    {
        @unlink(self::$publicKeyPath);
    }

    public function testValidSignature(): void
    {
        $verifier = new PayboxSignatureVerifier(self::$publicKeyPath);

        self::assertTrue($verifier->verify($this->createRequest(self::DATA . '&sign=' . $this->sign(self::DATA))));
    }

    public function testValidSignatureWithReturnUrlParameters(): void
    {
        $verifier = new PayboxSignatureVerifier(self::$publicKeyPath);
        // Les retours navigateur signent aussi les paramètres déjà présents dans l'URL de retour
        $data = 'ref=1&_hash=' . rawurlencode('a+b/c=') . '&' . self::DATA;

        self::assertTrue($verifier->verify($this->createRequest($data . '&sign=' . $this->sign($data))));
    }

    public function testTamperedData(): void
    {
        $verifier = new PayboxSignatureVerifier(self::$publicKeyPath);
        $tampered = str_replace('total=25000', 'total=100', self::DATA);

        self::assertFalse($verifier->verify($this->createRequest($tampered . '&sign=' . $this->sign(self::DATA))));
    }

    public function testMissingSignature(): void
    {
        $verifier = new PayboxSignatureVerifier(self::$publicKeyPath);

        self::assertFalse($verifier->verify($this->createRequest(self::DATA)));
    }

    public function testSignatureNotBase64(): void
    {
        $verifier = new PayboxSignatureVerifier(self::$publicKeyPath);

        self::assertFalse($verifier->verify($this->createRequest(self::DATA . '&sign=%25%25not-base64%25%25')));
    }

    public function testUnreadablePublicKey(): void
    {
        $verifier = new PayboxSignatureVerifier('/nonexistent/pubkey.pem');

        self::assertFalse($verifier->verify($this->createRequest(self::DATA . '&sign=' . $this->sign(self::DATA))));
    }

    public function testPayboxPublicKeyIsReadable(): void
    {
        $content = file_get_contents(__DIR__ . '/../../../../config/paybox/pubkey.pem');
        self::assertIsString($content);

        self::assertInstanceOf(\OpenSSLAsymmetricKey::class, openssl_pkey_get_public($content));
    }

    private function sign(string $data): string
    {
        self::assertTrue(openssl_sign($data, $signature, self::$privateKey, OPENSSL_ALGO_SHA1));
        self::assertIsString($signature);

        return rawurlencode(base64_encode($signature));
    }

    private function createRequest(string $queryString): Request
    {
        parse_str($queryString, $query);

        // QUERY_STRING brute, telle que transmise par le serveur web
        return new Request($query, server: ['REQUEST_URI' => '/association/paybox-callback?' . $queryString, 'QUERY_STRING' => $queryString]);
    }
}
