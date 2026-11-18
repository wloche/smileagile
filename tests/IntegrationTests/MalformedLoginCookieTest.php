<?php
/**
 * Class MalformedLoginCookieTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class MalformedLoginCookieTest
 *
 * A login cookie that isn't ours (not a JWT, not decodable, not signed by us) never gives a 500: cleared, back to the
 * home page (a guest page, the sign-in page, a language switch), or the protected page's own answer (the sign-in, a 401)
 *
 * @package Tests\IntegrationTests
 */
class MalformedLoginCookieTest extends IntegrationTest
{

    /**
     * The malformed cookies: [cookie]
     *
     * @return array<string, array{string}>
     */
    public static function cookies(): array
    {
        return [
            'not a JWT'          => ['abc'],
            'not decodable'      => ['a.b.c'],
            'not decodable JSON' => ['not.a.jwt'],
            'not signed by us'   => ['eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJ1c2VyLWlkIjoxfQ.c2lnbmF0dXJl'],
        ];
    }

    /**
     * Each page: its status, the cookie cleared
     */
    #[Test]
    #[DataProvider('cookies')]
    public function cleared(string $cookie): void
    {
        $client = new Client(['base_uri' => 'http://localhost/', 'http_errors' => false, 'allow_redirects' => false]);

        $pages = [
            '/'                            => 307,
            '/?lang=fr_FR'                 => 307,
            '/views/guest/changelog'       => 307,
            '/views/users/auth'            => 307,
            '/views/users/auth?lang=fr_FR' => 307,
            '/views/teams'                 => 302,
            '/api/teams'                   => 401,
        ];
        foreach ($pages as $page => $status) {
            $response = $client->get($page, ['headers' => ['Cookie' => "token=$cookie"]]);

            $this->assertSame($status, $response->getStatusCode(), $page);
            $this->assertStringStartsWith('token=deleted;', $response->getHeaderLine('Set-Cookie'), "$page: the cookie cleared");
            $this->assertStringContainsString('path=/', $response->getHeaderLine('Set-Cookie'), "$page: at its path");
        }
    }

}
