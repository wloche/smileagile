<?php
/**
 * Class JwtAuthenticationTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Auth\AuthorizationException;
use Auth\Jwt;
use Auth\JwtAuthentication;
use Core\Env;
use DateTimeImmutable;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Response;
use Tests\Core\UnitTest;

/**
 * Class JwtAuthenticationTest
 *
 * {@see JwtAuthentication}: the login token of a protected route, from the cookie or the `Bearer` header, over HTTPS
 * (but on the relaxed hosts), signed by us, within its dates, issued for this host; its claims in the `token`
 * attribute. The sessions opened before it (a token as {@see Jwt} issues it) still valid
 *
 * @package Tests\UnitTests
 */
class JwtAuthenticationTest extends UnitTest
{

    /** The request the handler got: none, not reached */
    private ?ServerRequestInterface $handled = null;

    /**
     * A token as Auth\Jwt issues it at the sign-in (the first user's): accepted, its claims in the request
     */
    #[Test]
    public function aSession(): void
    {
        $user = (new \Users\Mapper(Env::getDb()))->getById(1);
        $jwt = (string) (new Jwt(new \GuzzleHttp\Psr7\Request('GET', 'http://localhost/')))->withUser($user);

        $this->process($this->request()->withCookieParams(['token' => $jwt]));

        $this->assertNotNull($this->handled, 'Accepted');
        $this->assertSame(1, $this->handled->getAttribute(JwtAuthentication::ATTRIBUTE)['user-id']);
        $this->assertSame('localhost', $this->handled->getAttribute(JwtAuthentication::ATTRIBUTE)['iss']);
    }

    /**
     * The `Authorization: Bearer` header, before the cookie
     */
    #[Test]
    public function aBearerHeader(): void
    {
        $this->process($this->request()->withHeader('Authorization', 'Bearer ' . $this->issue(2)));

        $this->assertSame(2, $this->handled?->getAttribute(JwtAuthentication::ATTRIBUTE)['user-id']);
    }

    /**
     * A route the rule leaves out (a guest page, /mcp): through, without a token
     */
    #[Test]
    public function aRouteLeftOut(): void
    {
        (new JwtAuthentication(['localhost'], fn(ServerRequestInterface $request): bool => false))
            ->process($this->request(), $this->handler());

        $this->assertNotNull($this->handled);
        $this->assertNull($this->handled->getAttribute(JwtAuthentication::ATTRIBUTE));
    }

    /**
     * Over HTTPS, any host (its token issued for it)
     */
    #[Test]
    public function overHttps(): void
    {
        $this->process($this->request('https://www.example.com/views/teams')->withCookieParams(['token' => $this->issue(3, 'www.example.com')]));

        $this->assertSame(3, $this->handled?->getAttribute(JwtAuthentication::ATTRIBUTE)['user-id']);
    }

    /**
     * Over HTTP, a host that isn't relaxed: refused, as before (a configuration's error)
     */
    #[Test]
    public function overHttpElsewhere(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageIs('Insecure use of middleware over HTTP denied by configuration.');

        $this->process($this->request('http://www.example.com/views/teams')->withCookieParams(['token' => $this->issue(3, 'www.example.com')]));
    }

    /**
     * The tokens refused: [the token]
     *
     * @return array<string, array{string|null}>
     */
    public static function refused(): array
    {
        $secret = Env::getJwtSecret();
        $issue = static function (array $dates, string $issuer = 'localhost', ?string $key = null) use ($secret): string {
            $config = Configuration::forSymmetricSigner(new Sha256(), InMemory::plainText($key ?? $secret));
            $builder = $config->builder()->issuedBy($issuer)->withClaim('user-id', 1)
                ->issuedAt(new DateTimeImmutable($dates['iat'] ?? '-1 minute'))
                ->expiresAt(new DateTimeImmutable($dates['exp'] ?? '+1 hour'));
            if (isset($dates['nbf'])) {
                $builder = $builder->canOnlyBeUsedAfter(new DateTimeImmutable($dates['nbf']));
            }

            return $builder->getToken($config->signer(), $config->signingKey())->toString();
        };

        return [
            'none'                 => [null],
            'not a JWT'            => ['abc'],
            'not decodable'        => ['a.b.c'],
            'another secret'       => [$issue([], 'localhost', 'another-secret-for-the-tests-that-is-long-enough-0123456789')],
            'expired'              => [$issue(['iat' => '-2 hours', 'exp' => '-1 hour'])],
            'not valid yet'        => [$issue(['nbf' => '+1 hour'])],
            'issued in the future' => [$issue(['iat' => '+1 hour', 'exp' => '+2 hours'])],
            'another host'         => [$issue([], 'www.example.com')],
        ];
    }

    /**
     * Refused: not signed in (a 401, the sign-in page), the handler not reached
     */
    #[Test]
    #[DataProvider('refused')]
    public function aTokenRefused(?string $jwt): void
    {
        $request = $jwt === null ? $this->request() : $this->request()->withCookieParams(['token' => $jwt]);
        try {
            $this->process($request);
            $this->fail('Refused');
        } catch (AuthorizationException $e) {
            $this->assertNull($this->handled, 'The handler not reached');
        }
    }

    /**
     * A login token signed by us, for a host
     */
    private function issue(int $userId, string $host = 'localhost'): string
    {
        $config = Configuration::forSymmetricSigner(new Sha256(), InMemory::plainText(Env::getJwtSecret()));

        return $config->builder()->issuedBy($host)->withClaim('user-id', $userId)
            ->issuedAt(new DateTimeImmutable('-1 minute'))->expiresAt(new DateTimeImmutable('+1 hour'))
            ->getToken($config->signer(), $config->signingKey())->toString();
    }

    /**
     * A request to a protected page
     */
    private function request(string $uri = 'http://localhost/views/teams'): ServerRequestInterface
    {
        return (new ServerRequestFactory())->createServerRequest('GET', $uri);
    }

    /**
     * The middleware on a request, every route protected
     */
    private function process(ServerRequestInterface $request): ResponseInterface
    {
        return (new JwtAuthentication(['localhost'], fn(ServerRequestInterface $request): bool => true))
            ->process($request, $this->handler());
    }

    /**
     * A handler keeping the request it got
     */
    private function handler(): RequestHandlerInterface
    {
        return new class ($this) implements RequestHandlerInterface {
            public function __construct(private readonly JwtAuthenticationTest $test)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->test->handled($request);

                return new Response();
            }
        };
    }

    /**
     * The request the handler got
     */
    public function handled(ServerRequestInterface $request): void
    {
        $this->handled = $request;
    }

}
