<?php

declare(strict_types=1);

namespace AppBundle\IntegrationTests\Security;

use Afup\Tests\Support\IntegrationTestCase;
use AppBundle\Association\Model\User;
use Doctrine\DBAL\Connection;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestAssertionsTrait;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

/**
 * Vérifie la limitation des tentatives de connexion échouées sur le formulaire de connexion
 * (firewall legacy_secured_area), avec la limite de production (cf. LoginThrottlingKernel).
 */
final class LoginThrottlingTest extends IntegrationTestCase
{
    use WebTestAssertionsTrait;

    private const string LOGIN = 'utilisateur-connexion';
    private const string PASSWORD = 'correcte cheval batterie agrafe';
    /** Doit rester aligné avec login_throttling.yaml et config/packages/security.yaml. */
    private const int MAX_ATTEMPTS = 5;

    private KernelBrowser $client;

    #[\Override]
    protected static function createKernel(array $options = []): KernelInterface
    {
        // KernelTestCase mémorise la classe du kernel dans une propriété statique partagée, qu'un autre test
        // (ex. un data provider qui démarre le kernel) peut avoir déjà renseignée : on l'impose explicitement.
        static::$class = LoginThrottlingKernel::class;

        return parent::createKernel($options);
    }

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        // Les compteurs de tentatives sont persistés dans ce pool : on repart d'un état vierge à chaque test.
        $pool = self::getContainer()->get('cache.rate_limiter');
        self::assertInstanceOf(CacheItemPoolInterface::class, $pool);
        $pool->clear();

        $this->createUser();

        $client = self::getContainer()->get('test.client');
        self::assertInstanceOf(KernelBrowser::class, $client);
        $this->client = $client;
        self::getClient($client);
    }

    public function testLoginSucceedsBelowTheLimit(): void
    {
        $this->failLogins(self::MAX_ATTEMPTS - 1);

        $this->login(self::PASSWORD);

        self::assertResponseRedirects('/member/');
    }

    public function testLoginIsRefusedOnceTheLimitIsReached(): void
    {
        $this->failLogins(self::MAX_ATTEMPTS);

        // Même avec le bon mot de passe, la tentative suivante est refusée.
        $this->login(self::PASSWORD);

        self::assertResponseRedirects('/login');
        self::assertInstanceOf(TooManyLoginAttemptsAuthenticationException::class, $this->lastAuthenticationError());
    }

    private function failLogins(int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->login('mauvais mot de passe');
            self::assertResponseRedirects('/login');
            self::assertInstanceOf(BadCredentialsException::class, $this->lastAuthenticationError());
        }
    }

    private function login(string $password): void
    {
        $this->client->request('POST', '/login', [
            'utilisateur' => self::LOGIN,
            'mot_de_passe' => $password,
        ]);
    }

    private function lastAuthenticationError(): mixed
    {
        return $this->client->getRequest()->getSession()->get(SecurityRequestAttributes::AUTHENTICATION_ERROR);
    }

    private function createUser(): void
    {
        $passwordHasher = self::getContainer()->get(UserPasswordHasherInterface::class);

        self::getContainer()->get(Connection::class)->insert('afup_personnes_physiques', [
            'login' => self::LOGIN,
            'mot_de_passe' => $passwordHasher->hashPassword(new User(), self::PASSWORD),
            'email' => 'connexion@example.org',
            'nom' => 'Test',
            'prenom' => 'Utilisateur',
            'roles' => '["ROLE_USER"]',
            'adresse' => '1 rue du Test',
            'etat' => 1,
        ]);
    }
}
