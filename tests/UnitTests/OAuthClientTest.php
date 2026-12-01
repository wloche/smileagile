<?php
/**
 * Class OAuthClientTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use OAuth\Entities\Client;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class OAuthClientTest
 *
 * A client's redirect URIs: on localhost, registered without a port, any port allowed (RFC 8252, 7.3), nothing else
 *
 * @package Tests\UnitTests
 */
class OAuthClientTest extends UnitTest
{

    /** @var string[] Claude Code's metadata document's */
    private const REGISTERED = ['http://localhost/callback', 'http://127.0.0.1/callback'];

    /**
     * Its port allowed: the same URI added to the registered ones
     */
    #[Test]
    public function anyPortOnLocalhost(): void
    {
        foreach (['http://localhost:51863/callback', 'http://localhost:1/callback', 'http://localhost:51863/callback?a=b'] as $uri) {
            $client = new Client('id', 'name', [...self::REGISTERED, 'http://localhost/callback?a=b']);
            $client->allowLocalhostPort($uri);
            $this->assertContains($uri, (array) $client->getRedirectUri(), $uri);
        }
    }

    /**
     * Nothing else: another path, scheme or host, a port registered, userinfo; the registered ones unchanged
     */
    #[Test]
    public function nothingElse(): void
    {
        foreach ([
            null,
            'http://localhost/callback',
            'http://localhost:51863/other',
            'http://localhost:51863/callback/more',
            'https://localhost:51863/callback',
            'HTTP://localhost:51863/callback',
            'http://localhost.evil.example:51863/callback',
            'http://localhost:51863@evil.example/callback',
            'http://localhost:123456/callback',
            'http://127.0.0.1:51863/callback',
        ] as $uri) {
            $client = new Client('id', 'name', self::REGISTERED);
            $client->allowLocalhostPort($uri);
            $this->assertSame(self::REGISTERED, $client->getRedirectUri(), (string) $uri);
        }

        $client = new Client('id', 'name', ['http://localhost:6274/callback']);
        $client->allowLocalhostPort('http://localhost:6275/callback');
        $this->assertSame(['http://localhost:6274/callback'], $client->getRedirectUri(), 'A port registered: exact');
    }

}
