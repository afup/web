<?php

declare(strict_types=1);

namespace AppBundle\Payment;

final class PayboxInvalidSignatureException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Invalid Paybox signature');
    }
}
