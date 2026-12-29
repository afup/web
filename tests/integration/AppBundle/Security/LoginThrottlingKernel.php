<?php

declare(strict_types=1);

namespace AppBundle\IntegrationTests\Security;

use AppBundle\AppKernel;
use Symfony\Component\Config\Loader\LoaderInterface;

/**
 * Kernel de test qui rétablit la limite de tentatives de connexion de production.
 *
 * L'environnement de test relève cette limite (cf. when@test dans config/packages/security.yaml) pour ne pas
 * gêner les scénarios Behat : ce kernel la remet à sa valeur réelle (cf. login_throttling.yaml), dans un cache
 * séparé pour ne pas interférer avec le container de test standard.
 */
final class LoginThrottlingKernel extends AppKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_login_throttling';
    }

    #[\Override]
    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        parent::registerContainerConfiguration($loader);

        $loader->load(__DIR__ . '/login_throttling.yaml');
    }
}
