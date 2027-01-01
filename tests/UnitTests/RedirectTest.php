<?php
/**
 * Class RedirectTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\App;
use Core\Middleware\Redirect;
use DI\Container;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\NullLogger;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Core\UnitTest;

/**
 * Class RedirectTest
 *
 * {@see Redirect}: in production, another host or plain http redirected once, straight to https on `www`; then its
 * place in the whole app: before the routes and the authentication
 *
 * @package Tests\UnitTests
 */
class RedirectTest extends UnitTest
{

    /**
     * @return array<string, array{string, string, string|null, string}> The method, the address as the instance gets
     *                                                                   it (http), the visitor's scheme, the target
     */
    public static function redirectedProvider(): array
    {
        return [
            'without www'                  => ['GET', 'http://smileagile.io/', 'https', 'https://www.smileagile.io/'],
            'without www, path and query'  => ['GET', 'http://smileagile.io/views/guest/faq?lang=fr&a=b%20c', 'https', 'https://www.smileagile.io/views/guest/faq?lang=fr&a=b%20c'],
            'without www, the port'        => ['GET', 'http://smileagile.io:8080/health', 'https', 'https://www.smileagile.io/health'],
            'without www, http'            => ['GET', 'http://smileagile.io/health', null, 'https://www.smileagile.io/health'],
            'without www, https directly'  => ['GET', 'https://smileagile.io/health', null, 'https://www.smileagile.io/health'],
            'www, http'                    => ['GET', 'http://www.smileagile.io/health?a=b', 'http', 'https://www.smileagile.io/health?a=b'],
            'HEAD'                         => ['HEAD', 'http://smileagile.io/', 'https', 'https://www.smileagile.io/'],
            'POST'                         => ['POST', 'http://smileagile.io/mcp', 'https', 'https://www.smileagile.io/mcp'],
        ];
    }

    /**
     * One redirect, to https on www; a GET's is kept a day, another method's keeps the method (308)
     */
    #[Test]
    #[DataProvider('redirectedProvider')]
    public function redirected(string $method, string $address, ?string $scheme, string $target): void
    {
        $handler = self::handler();
        $response = self::redirect()->process(self::request($method, $address, $scheme), $handler);

        $this->assertNull($handler->request, 'the app not reached');
        $this->assertSame($method === 'POST' ? 308 : 301, $response->getStatusCode());
        $this->assertSame($target, $response->getHeaderLine('Location'));
        $this->assertSame('public, max-age=86400', $response->getHeaderLine('Cache-Control'));

        //--- The target, as CloudFront passes it on: no loop
        $handler = self::handler();
        $response = self::redirect()->process(self::request($method, str_replace('https:', 'http:', $target), 'https'), $handler);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertNotNull($handler->request);
    }

    /**
     * @return array<string, array{bool, string, string|null, string}> Enforced, the address, the visitor's scheme, the
     *                                                                 user agent
     */
    public static function notRedirectedProvider(): array
    {
        return [
            'www, https'             => [true, 'http://www.smileagile.io/', 'https', 'curl'],
            'AWS\'s health check'    => [true, 'http://172.31.0.1/health', null, 'ELB-HealthChecker/2.0'],
            'dev or UAT, localhost'  => [false, 'http://localhost:8080/', null, 'curl'],
        ];
    }

    /**
     * The site's own address, AWS's health check, another environment: let through
     */
    #[Test]
    #[DataProvider('notRedirectedProvider')]
    public function notRedirected(bool $enforced, string $address, ?string $scheme, string $userAgent): void
    {
        $handler = self::handler();
        $request = self::request('GET', $address, $scheme)->withHeader('User-Agent', $userAgent);

        $response = self::redirect($enforced)->process($request, $handler);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($request, $handler->request);
    }

    /**
     * @return array<string, array{string, string, int}> The method, the path, the redirect's status
     */
    public static function appProvider(): array
    {
        return [
            'a guest page'                     => ['GET', '/views/guest/faq', 301],
            'a signed-in page'                 => ['GET', '/views/teams', 301],
            'an API route'                     => ['GET', '/api/teams', 301],
            'an API route, a change'           => ['POST', '/api/teams', 308],
            'the MCP server, without a token'  => ['POST', '/mcp', 308],
            'no such page'                     => ['GET', '/no/such/page', 301],
        ];
    }

    /**
     * The whole app, as in production: every address redirected, none refused before (the login token's check refuses
     * another host)
     */
    #[Test]
    #[DataProvider('appProvider')]
    public function app(string $method, string $path, int $status): void
    {
        $app = (new App(redirect: true))->get();

        $response = $app->handle(self::request($method, "http://smileagile.io$path?a=b", 'https'));

        $this->assertSame($status, $response->getStatusCode());
        $this->assertSame("https://www.smileagile.io$path?a=b", $response->getHeaderLine('Location'));
    }

    /**
     * On the site's address, the signed-in routes answer as before: the sign-in page, a 401
     */
    #[Test]
    public function appOnItsAddress(): void
    {
        $app = (new App(redirect: true))->get();

        $response = $app->handle(self::request('GET', 'http://www.smileagile.io/views/teams', 'https'));
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringStartsWith('/views/users/auth', $response->getHeaderLine('Location'));

        $response = $app->handle(self::request('GET', 'http://www.smileagile.io/api/teams', 'https'));
        $this->assertSame(401, $response->getStatusCode());
    }

    /**
     * The middleware, without a log
     */
    private static function redirect(bool $enforced = true): Redirect
    {
        $container = new Container();
        $container->set('logger', new NullLogger());

        return new Redirect($container, $enforced);
    }

    /**
     * A request as the instance gets it from CloudFront
     *
     * @param string|null $scheme The visitor's (`X-Forwarded-Proto`): null, none
     */
    private static function request(string $method, string $address, ?string $scheme): ServerRequestInterface
    {
        $request = (new ServerRequestFactory())->createServerRequest($method, $address, ['REMOTE_ADDR' => '130.176.0.1']);

        return $scheme === null ? $request : $request->withHeader('X-Forwarded-Proto', $scheme);
    }

    /**
     * A handler keeping the request it got (null: not reached)
     *
     * @return RequestHandlerInterface&object{request: ServerRequestInterface|null} Its request public, for the asserts
     */
    private static function handler(): RequestHandlerInterface
    {
        return new class implements RequestHandlerInterface {
            public ?ServerRequestInterface $request = null;

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->request = $request;
                return (new ResponseFactory())->createResponse(200);
            }
        };
    }

}
