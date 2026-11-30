<?php

declare(strict_types=1);

namespace AppBundle\Listener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * Une URL en `/index.php/…` répond comme l'URL sans front controller, mais avec `/index.php` pour base :
 * la canonical et tous les liens de la page reprennent ce préfixe, et le site entier existe en double.
 * La redirection est d'abord faite par `htdocs/.htaccess` ; cet écouteur couvre les serveurs qui ne le lisent pas.
 */
#[AsEventListener(event: 'kernel.request', priority: 512)]
final readonly class FrontControllerRedirectListener
{
    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || '/index.php' !== $request->getBaseUrl()) {
            return;
        }

        // La query string est reprise telle quelle, sans la normalisation de Request::getQueryString().
        $queryString = $request->server->getString('QUERY_STRING');

        $event->setResponse(new RedirectResponse(
            $request->getSchemeAndHttpHost() . $request->getPathInfo() . ('' !== $queryString ? '?' . $queryString : ''),
            Response::HTTP_MOVED_PERMANENTLY,
        ));
    }
}
