<?php
/**
 * Class RequestBaseUrlTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Core\UnitTest;

/**
 * Class RequestBaseUrlTest
 *
 * {@see Request::baseUrl()}: the links built from a request point to the environment serving it, with its port
 * in dev, and `https` behind CloudFront (`X-Forwarded-Proto`)
 *
 * @package Tests\UnitTests
 */
class RequestBaseUrlTest extends UnitTest
{

    /**
     * @return array [request URI, X-Forwarded-Proto (null: none), expected base URL]
     */
    public static function requestProvider(): array
    {
        return [
            'dev, the Docker port'          => ['http://localhost:8080/views/teams', null, 'http://localhost:8080'],
            'dev, inside the container'     => ['http://localhost/mcp', null, 'http://localhost'],
            'path and query left out'       => ['http://localhost:8080/oauth/authorize?client_id=x&state=y', null, 'http://localhost:8080'],
            'production, behind CloudFront' => ['http://www.smileagile.io/mcp', 'https', 'https://www.smileagile.io'],
            'https, its default port'       => ['https://www.smileagile.io/views/teams', null, 'https://www.smileagile.io'],
            'https forwarded, another port' => ['http://localhost:8443/mcp', 'https', 'https://localhost:8443'],
        ];
    }

    /**
     * @param string $uri
     * @param string|null $forwardedProto
     * @param string $expected
     */
    #[Test]
    #[DataProvider('requestProvider')]
    public function baseUrl(string $uri, ?string $forwardedProto, string $expected): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', $uri);
        if ($forwardedProto !== null) {
            $request = $request->withHeader('X-Forwarded-Proto', $forwardedProto);
        }

        $this->assertEquals($expected, Request::baseUrl($request));
    }

}
