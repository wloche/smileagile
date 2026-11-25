<?php
/**
 * Class NavbarTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class NavbarTest
 *
 * The navbar's links (layout.html): signed out, the public pages'; signed in, the app's only (Documentation kept), so an
 * administrator's fits in French; Pricing, About and Contact in the footer, on every page
 *
 * @package Tests\IntegrationTests
 */
class NavbarTest extends IntegrationTest
{

    /** @var int The first administrator (USERS.ADMIN) */
    private const ADMIN = 1;

    /** @var list<string> The public pages moved to the footer when signed in */
    private const PUBLIC_PAGES = ['/views/guest/pricing', '/views/guest/about', '/views/guest/contact'];

    /**
     * Signed out: the public pages in the navbar and in the footer
     */
    #[Test]
    public function signedOutTheNavbarHasThePublicPages(): void
    {
        $page = self::page('/views/guest/faq');
        foreach (self::PUBLIC_PAGES as $path) {
            $this->assertStringContainsString('href="' . $path . '"', self::navbar($page), "The navbar: $path");
            $this->assertStringContainsString('href="' . $path . '"', self::footer($page), "The footer: $path");
        }
        $this->assertStringContainsString('href="/views/guest/documentation"', self::navbar($page));
    }

    /**
     * Signed in: the app's links and Documentation in the navbar, the public pages in the footer only
     */
    #[Test]
    public function signedInTheNavbarHasTheAppsLinks(): void
    {
        $page = self::page('/views/teams', self::ADMIN);
        foreach (self::PUBLIC_PAGES as $path) {
            $this->assertStringNotContainsString('href="' . $path . '"', self::navbar($page), "Not in the navbar: $path");
            $this->assertStringContainsString('href="' . $path . '"', self::footer($page), "The footer: $path");
        }
        //--- Documentation, and an administrator's Users (My teams, My departments: their owners', not in every database)
        foreach (['/views/guest/documentation', '/views/users'] as $path) {
            $this->assertStringContainsString('href="' . $path . '"', self::navbar($page), "The navbar: $path");
        }
    }

    /**
     * The navbar's part of a page
     *
     * @param string $page
     *
     * @return string
     */
    private static function navbar(string $page): string
    {
        $start = (int) strpos($page, '<nav id="navbar"');

        return substr($page, $start, (int) strpos($page, '</nav>', $start) - $start);
    }

    /**
     * The page's footer (not a modal's, `modal-card-foot`)
     *
     * @param string $page
     *
     * @return string
     */
    private static function footer(string $page): string
    {
        $start = (int) strpos($page, '<footer class="footer">');

        return substr($page, $start, (int) strpos($page, '</footer>', $start) - $start);
    }

    /**
     * A page, signed out or signed in as a user
     *
     * @param string $uri
     * @param int|null $userId
     *
     * @return string
     */
    private static function page(string $uri, ?int $userId = null): string
    {
        $headers = ['Cookie' => 'lang=en-US'];
        if ($userId !== null) {
            $user = (new \Users\Mapper(Env::getDb()))->getById($userId);
            $jwt = (string) (new \Auth\Jwt(new \GuzzleHttp\Psr7\Request('GET', 'http://localhost/')))->withUser($user);
            $headers['Cookie'] .= '; token=' . $jwt;
        }
        $response = (new Client(['base_uri' => 'http://localhost/', 'allow_redirects' => false, 'http_errors' => false]))
            ->request('GET', $uri, ['headers' => $headers]);
        self::assertEquals(200, $response->getStatusCode(), $uri);

        return (string) $response->getBody();
    }

}
