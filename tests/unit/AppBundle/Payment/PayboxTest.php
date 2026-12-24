<?php

declare(strict_types=1);

namespace AppBundle\Tests\Payment;

use AppBundle\Payment\Paybox;
use AppBundle\Payment\PayboxBilling;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PayboxTest extends TestCase
{
    #[DataProvider('generateDateProvider')]
    public function testGenerate(
        string $domainServer,
        string $secretKey,
        string $site,
        string $rang,
        string $identifiant,
        \DateTimeImmutable $currentDate,
        \Closure $callback,
        PayboxBilling $billing,
        string $expected,
    ): void {
        $paybox = new Paybox($domainServer, $secretKey, $site, $rang, $identifiant);

        $callback($paybox);

        $actual = $paybox->generate($currentDate, $billing);

        self::assertEquals($expected, $actual);
    }

    public static function generateDateProvider(): array
    {
        $casGeneral = <<<EOF
<form method="POST" action="https://preprod-tpeweb.paybox.com/cgi/MYchoix_pagepaiement.cgi">
  <input type="hidden" name="PBX_SITE" value="1999888">
  <input type="hidden" name="PBX_RANG" value="32">
  <input type="hidden" name="PBX_IDENTIFIANT" value="110647233">
  <input type="hidden" name="PBX_TOTAL" value="2500">
  <input type="hidden" name="PBX_DEVISE" value="978">
  <input type="hidden" name="PBX_LANGUE" value="FRA">
  <input type="hidden" name="PBX_CMD" value="TEST Paybox">
  <input type="hidden" name="PBX_PORTEUR" value="test@paybox.com">
  <input type="hidden" name="PBX_RETOUR" value="total:M;cmd:R;autorisation:A;transaction:T;status:E;sign:K">
  <input type="hidden" name="PBX_HASH" value="SHA512">
  <input type="hidden" name="PBX_TIME" value="2018-03-02T20:20:19+01:00">
  <input type="hidden" name="PBX_SOURCE" value="HTML">
  <input type="hidden" name="PBX_TYPEPAIEMENT" value="CARTE">
  <input type="hidden" name="PBX_TYPECARTE" value="CB">
  <input type="hidden" name="PBX_SHOPPINGCART" value="&lt;?xml version=&quot;1.0&quot; encoding=&quot;utf-8&quot;?&gt;&lt;shoppingcart&gt;&lt;total&gt;&lt;totalQuantity&gt;1&lt;/totalQuantity&gt;&lt;/total&gt;&lt;/shoppingcart&gt;">
  <input type="hidden" name="PBX_BILLING" value="&lt;?xml version=&quot;1.0&quot; encoding=&quot;utf-8&quot;?&gt;&lt;Billing&gt;&lt;Address&gt;&lt;FirstName&gt;Inconnu&lt;/FirstName&gt;&lt;LastName&gt;Inconnu&lt;/LastName&gt;&lt;Address1&gt;Inconnu&lt;/Address1&gt;&lt;ZipCode&gt;Inconnu&lt;/ZipCode&gt;&lt;City&gt;Inconnu&lt;/City&gt;&lt;CountryCode&gt;250&lt;/CountryCode&gt;&lt;/Address&gt;&lt;/Billing&gt;">
  <input type="hidden" name="PBX_HMAC" value="4AB5E77AF11597CAF0551684C803B8D99D0B994E64ABA9F10B8E4CECDAA24061281268AFDDA4E1A38A14F70172A04D4C1CFAE4FA9822B18815546B346BCA0483">
  <button type="submit" class="button button--call-to-action paiement">Régler par carte</button>
</form>
EOF;

        $avecBilling = <<<EOF
<form method="POST" action="https://preprod-tpeweb.paybox.com/cgi/MYchoix_pagepaiement.cgi">
  <input type="hidden" name="PBX_SITE" value="1999888">
  <input type="hidden" name="PBX_RANG" value="32">
  <input type="hidden" name="PBX_IDENTIFIANT" value="110647233">
  <input type="hidden" name="PBX_TOTAL" value="2500">
  <input type="hidden" name="PBX_DEVISE" value="978">
  <input type="hidden" name="PBX_LANGUE" value="FRA">
  <input type="hidden" name="PBX_CMD" value="TEST Paybox">
  <input type="hidden" name="PBX_PORTEUR" value="test@paybox.com">
  <input type="hidden" name="PBX_RETOUR" value="total:M;cmd:R;autorisation:A;transaction:T;status:E;sign:K">
  <input type="hidden" name="PBX_HASH" value="SHA512">
  <input type="hidden" name="PBX_TIME" value="2018-03-02T20:20:19+01:00">
  <input type="hidden" name="PBX_SOURCE" value="HTML">
  <input type="hidden" name="PBX_TYPEPAIEMENT" value="CARTE">
  <input type="hidden" name="PBX_TYPECARTE" value="CB">
  <input type="hidden" name="PBX_SHOPPINGCART" value="&lt;?xml version=&quot;1.0&quot; encoding=&quot;utf-8&quot;?&gt;&lt;shoppingcart&gt;&lt;total&gt;&lt;totalQuantity&gt;1&lt;/totalQuantity&gt;&lt;/total&gt;&lt;/shoppingcart&gt;">
  <input type="hidden" name="PBX_BILLING" value="&lt;?xml version=&quot;1.0&quot; encoding=&quot;utf-8&quot;?&gt;&lt;Billing&gt;&lt;Address&gt;&lt;FirstName&gt;Jean&lt;/FirstName&gt;&lt;LastName&gt;Maurice&lt;/LastName&gt;&lt;Address1&gt;20 rue des fleurs&lt;/Address1&gt;&lt;ZipCode&gt;75003&lt;/ZipCode&gt;&lt;City&gt;Paris&lt;/City&gt;&lt;CountryCode&gt;250&lt;/CountryCode&gt;&lt;/Address&gt;&lt;/Billing&gt;">
  <input type="hidden" name="PBX_HMAC" value="F345ECE92DE4FC8F1636D07D33A37F3F31C8B8D9540F76870FB484DA6A7D9185FD4917386ABD09F57A7631D5A6B35E6A7F2F10A8EE3026B86C46BAC6CA2E3FE0">
  <button type="submit" class="button button--call-to-action paiement">Régler par carte</button>
</form>
EOF;

        $urlRetour = <<<EOF
<form method="POST" action="https://preprod-tpeweb.paybox.com/cgi/MYchoix_pagepaiement.cgi">
  <input type="hidden" name="PBX_SITE" value="1999888">
  <input type="hidden" name="PBX_RANG" value="32">
  <input type="hidden" name="PBX_IDENTIFIANT" value="110647233">
  <input type="hidden" name="PBX_TOTAL" value="2500">
  <input type="hidden" name="PBX_DEVISE" value="978">
  <input type="hidden" name="PBX_LANGUE" value="FRA">
  <input type="hidden" name="PBX_CMD" value="TEST Paybox">
  <input type="hidden" name="PBX_PORTEUR" value="test@paybox.com">
  <input type="hidden" name="PBX_ANNULE" value="http://test2.com">
  <input type="hidden" name="PBX_EFFECTUE" value="http://test4.com">
  <input type="hidden" name="PBX_REFUSE" value="http://test3.com">
  <input type="hidden" name="PBX_RETOUR" value="total:M;cmd:R;autorisation:A;transaction:T;status:E;sign:K">
  <input type="hidden" name="PBX_HASH" value="SHA512">
  <input type="hidden" name="PBX_TIME" value="2018-03-02T20:20:19+01:00">
  <input type="hidden" name="PBX_SOURCE" value="HTML">
  <input type="hidden" name="PBX_TYPEPAIEMENT" value="CARTE">
  <input type="hidden" name="PBX_TYPECARTE" value="CB">
  <input type="hidden" name="PBX_REPONDRE_A" value="http://reponseA">
  <input type="hidden" name="PBX_SHOPPINGCART" value="&lt;?xml version=&quot;1.0&quot; encoding=&quot;utf-8&quot;?&gt;&lt;shoppingcart&gt;&lt;total&gt;&lt;totalQuantity&gt;1&lt;/totalQuantity&gt;&lt;/total&gt;&lt;/shoppingcart&gt;">
  <input type="hidden" name="PBX_BILLING" value="&lt;?xml version=&quot;1.0&quot; encoding=&quot;utf-8&quot;?&gt;&lt;Billing&gt;&lt;Address&gt;&lt;FirstName&gt;Inconnu&lt;/FirstName&gt;&lt;LastName&gt;Inconnu&lt;/LastName&gt;&lt;Address1&gt;Inconnu&lt;/Address1&gt;&lt;ZipCode&gt;Inconnu&lt;/ZipCode&gt;&lt;City&gt;Inconnu&lt;/City&gt;&lt;CountryCode&gt;250&lt;/CountryCode&gt;&lt;/Address&gt;&lt;/Billing&gt;">
  <input type="hidden" name="PBX_HMAC" value="49F705BA933EF25D114E08C1B718A53BE7A25F939A6D6186F67FDEA7B71753B15C037B1781BC8D4BACCB5A780777C51824ABDFD7111C3824CF07A3A12BDB73EA">
  <button type="submit" class="button button--call-to-action paiement">Régler par carte</button>
</form>
EOF;

        $preprodTestSecretKey = '0123456789ABCDEF0123456789ABCDEF0123456789ABCDEF0123456789ABCDEF0123456789ABCDEF0123456789ABCDEF0123456789ABCDEF0123456789ABCDEF';
        $preprodDomainServer = 'preprod-tpeweb.paybox.com';
        $testSite = '1999888';
        $testRang = '32';
        $testIdentifiant = '110647233';

        $billingEmpty = new PayboxBilling('', '', '', '', '', '');
        $billing = new PayboxBilling('Jean', 'Maurice', '20 rue des fleurs', '75003', 'Paris', 'FR');

        return [
            'Cas général' => [
                'domainServer' => $preprodDomainServer,
                'secretKey' => $preprodTestSecretKey,
                'site' => $testSite,
                'rang' => $testRang,
                'identifiant' => $testIdentifiant,
                'currentDate' => new \DateTimeImmutable('2018-03-02 20:20:19'),
                'callback' => function (Paybox $paybox): void {
                    $paybox->setTotal(2500);
                    $paybox->setCmd('TEST Paybox');
                    $paybox->setPorteur('test@paybox.com');
                },
                'billing' => $billingEmpty,
                'expected' => $casGeneral,
            ],
            'Avec un billing' => [
                'domainServer' => $preprodDomainServer,
                'secretKey' => $preprodTestSecretKey,
                'site' => $testSite,
                'rang' => $testRang,
                'identifiant' => $testIdentifiant,
                'currentDate' => new \DateTimeImmutable('2018-03-02 20:20:19'),
                'callback' => function (Paybox $paybox): void {
                    $paybox->setTotal(2500);
                    $paybox->setCmd('TEST Paybox');
                    $paybox->setPorteur('test@paybox.com');
                },
                'billing' => $billing,
                'expected' => $avecBilling,
            ],
            'URL de retour' => [
                'domainServer' => $preprodDomainServer,
                'secretKey' => $preprodTestSecretKey,
                'site' => $testSite,
                'rang' => $testRang,
                'identifiant' => $testIdentifiant,
                'currentDate' => new \DateTimeImmutable('2018-03-02 20:20:19'),
                'callback' => function (Paybox $paybox): void {
                    $paybox->setTotal(2500);
                    $paybox->setCmd('TEST Paybox');
                    $paybox->setPorteur('test@paybox.com');
                    $paybox->setUrlRetourErreur('http://test.com');
                    $paybox->setUrlRetourAnnule('http://test2.com');
                    $paybox->setUrlRetourRefuse('http://test3.com');
                    $paybox->setUrlRetourEffectue('http://test4.com');
                    $paybox->setUrlRepondreA('http://reponseA');
                },
                'billing' => $billingEmpty,
                'expected' => $urlRetour,
            ],
        ];
    }
}
