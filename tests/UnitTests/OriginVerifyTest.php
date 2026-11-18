<?php
/**
 * Class OriginVerifyTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Env;
use Core\Middleware\OriginVerify;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Core\UnitTest;

/**
 * Class OriginVerifyTest
 *
 * {@see OriginVerify}: in production, only the requests with CloudFront's secret header, or from the machine itself;
 * without a secret set, let through (the site in maintenance); the header never passed on to the app.
 * {@see Env::getOriginSecrets()}: the current and previous secrets, the short ones ignored
 *
 * @package Tests\UnitTests
 */
class OriginVerifyTest extends UnitTest
{

    /** @var string The current secret */
    private const SECRET = 'a7f3c9e1b5d2048f6a3e9c1b7d5f2a0e8c6b4d2f0a1e3c5b7d9f1a3e5c7b9d1f';

    /** @var string The previous secret, during a rotation */
    private const PREVIOUS = '0f1e2d3c4b5a69788796a5b4c3d2e1f00f1e2d3c4b5a69788796a5b4c3d2e1f0';

    /**
     * @return array [enforced, secrets, the header's value (null: none), the peer, expected status]
     */
    public static function requestProvider(): array
    {
        $secrets = [self::SECRET, self::PREVIOUS];

        return [
            'production, the secret'          => [true, $secrets, self::SECRET, '130.176.0.1', 200],
            'production, the previous secret' => [true, $secrets, self::PREVIOUS, '130.176.0.1', 200],
            'production, a wrong value'       => [true, $secrets, 'guess', '203.0.113.7', 403],
            'production, the secret cut'      => [true, $secrets, substr(self::SECRET, 0, 32), '203.0.113.7', 403],
            'production, empty'               => [true, $secrets, '', '203.0.113.7', 403],
            'production, no header'           => [true, $secrets, null, '203.0.113.7', 403],
            'production, the machine itself'  => [true, $secrets, null, '127.0.0.1', 200],
            'production, the loopback IPv6'   => [true, $secrets, null, '::1', 200],
            'production, no secret set'       => [true, [], null, '203.0.113.7', 200],
            'dev or UAT, no header'           => [false, $secrets, null, '172.18.0.1', 200],
        ];
    }

    /**
     * @param bool $enforced
     * @param string[] $secrets
     * @param string|null $header
     * @param string $peer
     * @param int $expected
     */
    #[Test]
    #[DataProvider('requestProvider')]
    public function process(bool $enforced, array $secrets, ?string $header, string $peer, int $expected): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('POST', 'http://www.smileagile.io/oauth/register', ['REMOTE_ADDR' => $peer]);
        if ($header !== null) {
            $request = $request->withHeader(OriginVerify::HEADER, $header);
        }
        $handler = self::handler();

        $response = @(new OriginVerify($enforced, $secrets))->process($request, $handler);

        $this->assertEquals($expected, $response->getStatusCode());
        if ($expected === 200) {
            $this->assertFalse($handler->request->hasHeader(OriginVerify::HEADER), 'the header not passed on to the app');
        } else {
            $this->assertNull($handler->request, 'the app not reached');
            $this->assertEquals('Forbidden', (string) $response->getBody());
        }
    }

    /**
     * The secrets from the environment: the current one, then the previous one; shorter than 32 characters, ignored
     */
    #[Test]
    public function originSecrets(): void
    {
        $saved = [getenv('ORIGIN_VERIFY_SECRET'), getenv('ORIGIN_VERIFY_SECRET_PREVIOUS')];
        try {
            putenv('ORIGIN_VERIFY_SECRET');
            putenv('ORIGIN_VERIFY_SECRET_PREVIOUS');
            $this->assertSame([], Env::getOriginSecrets());

            putenv('ORIGIN_VERIFY_SECRET=' . self::SECRET);
            $this->assertSame([self::SECRET], Env::getOriginSecrets());

            putenv('ORIGIN_VERIFY_SECRET_PREVIOUS=' . self::PREVIOUS);
            $this->assertSame([self::SECRET, self::PREVIOUS], Env::getOriginSecrets());

            putenv('ORIGIN_VERIFY_SECRET=tooShort');
            $this->assertSame([self::PREVIOUS], Env::getOriginSecrets());
        } finally {
            putenv($saved[0] === false ? 'ORIGIN_VERIFY_SECRET' : 'ORIGIN_VERIFY_SECRET=' . $saved[0]);
            putenv($saved[1] === false ? 'ORIGIN_VERIFY_SECRET_PREVIOUS' : 'ORIGIN_VERIFY_SECRET_PREVIOUS=' . $saved[1]);
        }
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
