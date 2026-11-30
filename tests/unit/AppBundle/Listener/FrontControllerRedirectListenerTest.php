<?php

declare(strict_types=1);

namespace AppBundle\Tests\Listener;

use AppBundle\Listener\FrontControllerRedirectListener;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class FrontControllerRedirectListenerTest extends TestCase
{
    #[DataProvider('frontControllerUris')]
    public function testUrlWithFrontControllerIsRedirected(string $requestUri, string $expectedLocation): void
    {
        $event = $this->dispatch($this->createRequest($requestUri));

        $response = $event->getResponse();
        self::assertNotNull($response);
        self::assertSame(Response::HTTP_MOVED_PERMANENTLY, $response->getStatusCode());
        self::assertSame($expectedLocation, $response->headers->get('Location'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function frontControllerUris(): iterable
    {
        yield 'front controller seul' => ['/index.php', 'https://afup.org/'];
        yield 'racine' => ['/index.php/', 'https://afup.org/'];
        yield 'page' => ['/index.php/news/', 'https://afup.org/news/'];
        yield 'query string reprise telle quelle' => [
            '/index.php/talks/?q=&hPP=7&fR%5Bevent.title%5D%5B0%5D=Forum%20PHP%202022',
            'https://afup.org/talks/?q=&hPP=7&fR%5Bevent.title%5D%5B0%5D=Forum%20PHP%202022',
        ];
    }

    public function testUrlWithoutFrontControllerIsNotRedirected(): void
    {
        // Réécriture interne d'Apache : le script est /index.php, mais l'URL demandée ne le contient pas.
        self::assertNull($this->dispatch($this->createRequest('/news/?page=2'))->getResponse());
    }

    public function testSubRequestIsNotRedirected(): void
    {
        $event = $this->dispatch($this->createRequest('/index.php/news/'), HttpKernelInterface::SUB_REQUEST);

        self::assertNull($event->getResponse());
    }

    private function createRequest(string $requestUri): Request
    {
        return Request::create('https://afup.org' . $requestUri, server: [
            'SCRIPT_NAME' => '/index.php',
            'SCRIPT_FILENAME' => '/var/www/html/htdocs/index.php',
        ]);
    }

    private function dispatch(Request $request, int $requestType = HttpKernelInterface::MAIN_REQUEST): RequestEvent
    {
        $event = new RequestEvent(self::createStub(HttpKernelInterface::class), $request, $requestType);
        (new FrontControllerRedirectListener())($event);

        return $event;
    }
}
