<?php

declare(strict_types=1);

namespace AppBundle\Tests\Recaptcha;

use AppBundle\Recaptcha\IsValidRecaptcha;
use AppBundle\Recaptcha\IsValidRecaptchaValidator;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Log\LogLevel;
use Symfony\Component\ErrorHandler\BufferingLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

/**
 * @extends ConstraintValidatorTestCase<IsValidRecaptchaValidator>
 */
#[AllowMockObjectsWithoutExpectations] // ConstraintValidatorTestCase mocke le validator contextuel en interne
final class IsValidRecaptchaValidatorTest extends ConstraintValidatorTestCase
{
    private MockHttpClient $httpClient;
    private RequestStack $requestStack;
    private BufferingLogger $logger;

    protected function createValidator(): IsValidRecaptchaValidator
    {
        $this->httpClient = new MockHttpClient();
        $this->requestStack = new RequestStack();
        $this->logger = new BufferingLogger();

        return new IsValidRecaptchaValidator($this->httpClient, $this->requestStack, 'cle-secrete', true, $this->logger);
    }

    #[Test]
    public function unJetonAccepteParGoogleNeProduitAucuneViolation(): void
    {
        $response = new JsonMockResponse(['success' => true]);
        $this->httpClient->setResponseFactory([$response]);
        $this->submitToken('jeton-du-widget');

        $this->validator->validate(null, new IsValidRecaptcha());

        $this->assertNoViolation();
        self::assertSame('POST', $response->getRequestMethod());
        self::assertSame('https://www.google.com/recaptcha/api/siteverify', $response->getRequestUrl());
        parse_str((string) $response->getRequestOptions()['body'], $body);
        self::assertSame(
            ['secret' => 'cle-secrete', 'response' => 'jeton-du-widget', 'remoteip' => '203.0.113.7'],
            $body,
        );
    }

    #[Test]
    public function unJetonRefuseParGoogleProduitUneViolation(): void
    {
        $this->httpClient->setResponseFactory([
            new JsonMockResponse(['success' => false, 'error-codes' => ['invalid-input-response']]),
        ]);
        $this->submitToken('jeton-expire');

        $this->validator->validate(null, new IsValidRecaptcha());

        $this->buildViolation((new IsValidRecaptcha())->message)->assertRaised();
    }

    /**
     * Formulaire posté sans passer par le widget (robot, JS bloqué) : inutile d'interroger Google.
     */
    #[Test]
    public function sansJetonOnProduitUneViolationSansAppelerGoogle(): void
    {
        $this->submitToken('');

        $this->validator->validate(null, new IsValidRecaptcha());

        self::assertSame(0, $this->httpClient->getRequestsCount());
        $this->buildViolation((new IsValidRecaptcha())->message)->assertRaised();
    }

    /**
     * Désactivé en env test : le widget n'est pas affiché, le formulaire doit passer quand même.
     */
    #[Test]
    public function desactiveOnAccepteToutSansAppelerGoogle(): void
    {
        $this->validator = new IsValidRecaptchaValidator($this->httpClient, $this->requestStack, 'cle-secrete', false, $this->logger);
        $this->validator->initialize($this->context);
        $this->submitToken('');

        $this->validator->validate(null, new IsValidRecaptcha());

        self::assertSame(0, $this->httpClient->getRequestsCount());
        $this->assertNoViolation();
    }

    /**
     * Si on ne peut pas vérifier le captcha, on refuse le formulaire plutôt que de laisser passer
     * un robot, sans pour autant afficher une page d'erreur 500. L'erreur est loguée pour
     * qu'une panne côté Google se voie en prod.
     */
    #[Test]
    #[DataProvider('errorResponses')]
    public function googleEnErreurProduitUneViolationEtLogueLErreur(MockResponse $response): void
    {
        $this->httpClient->setResponseFactory([$response]);
        $this->submitToken('jeton-du-widget');

        $this->validator->validate(null, new IsValidRecaptcha());

        $this->buildViolation((new IsValidRecaptcha())->message)->assertRaised();
        $logs = $this->logger->cleanLogs();
        self::assertCount(1, $logs);
        [$level, $message, $context] = $logs[0];
        self::assertSame(LogLevel::ERROR, $level);
        self::assertSame('Vérification reCAPTCHA impossible', $message);
        self::assertInstanceOf(\Throwable::class, $context['exception'] ?? null);
    }

    /**
     * @return iterable<string, array{MockResponse}>
     */
    public static function errorResponses(): iterable
    {
        yield 'erreur réseau' => [new MockResponse(info: ['error' => 'Could not resolve host: www.google.com'])];
        yield 'erreur serveur' => [new MockResponse('', ['http_code' => 503])];
        yield 'réponse illisible' => [new MockResponse('<html>Service Unavailable</html>')];
    }

    private function submitToken(string $token): void
    {
        $this->requestStack->push(Request::create(
            '/formulaire',
            'POST',
            [IsValidRecaptchaValidator::TOKEN_FIELD => $token],
            server: ['REMOTE_ADDR' => '203.0.113.7'],
        ));
    }
}
