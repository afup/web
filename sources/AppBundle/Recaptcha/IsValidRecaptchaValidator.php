<?php

declare(strict_types=1);

namespace AppBundle\Recaptcha;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class IsValidRecaptchaValidator extends ConstraintValidator
{
    private const string VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    /** Champ dans lequel le widget Google poste le jeton, hors du formulaire Symfony. */
    public const string TOKEN_FIELD = 'g-recaptcha-response';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly RequestStack $requestStack,
        #[Autowire('%env(RECAPTCHA_PRIVATE_KEY)%')]
        private readonly string $secretKey,
        #[Autowire('%app.recaptcha.enabled%')]
        private readonly bool $enabled,
        private readonly LoggerInterface $logger,
    ) {}

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof IsValidRecaptcha) {
            throw new UnexpectedTypeException($constraint, IsValidRecaptcha::class);
        }

        if (!$this->enabled) {
            return;
        }

        $request = $this->requestStack->getMainRequest();
        $token = $request?->request->getString(self::TOKEN_FIELD) ?? '';

        if ($token === '') {
            $this->context->buildViolation($constraint->message)->addViolation();

            return;
        }

        try {
            $result = $this->httpClient->request('POST', self::VERIFY_URL, [
                'body' => [
                    'secret' => $this->secretKey,
                    'response' => $token,
                    'remoteip' => $request?->getClientIp(),
                ],
            ])->toArray();
        } catch (HttpClientExceptionInterface $e) {
            $this->logger->error('Vérification reCAPTCHA impossible', ['exception' => $e]);
            $result = [];
        }

        if (($result['success'] ?? false) !== true) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }
    }
}
