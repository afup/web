<?php

declare(strict_types=1);

namespace AppBundle\Recaptcha;

use Symfony\Component\Validator\Constraint;

#[\Attribute]
class IsValidRecaptcha extends Constraint
{
    public string $message = 'This value is not a valid captcha.';

    #[\Override]
    public function getTargets(): string
    {
        return self::PROPERTY_CONSTRAINT;
    }
}
