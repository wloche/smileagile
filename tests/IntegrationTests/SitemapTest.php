<?php
/**
 * Class SitemapTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class SitemapTest
 *
 * /sitemap.xml: the public pages, nothing behind a login nor disallowed by robots.txt; robots.txt points to it
 *
 * @package Tests\IntegrationTests
 */
class SitemapTest extends IntegrationTest
{

    #[Test]
    public function sitemap(): void
    {
        $response = (new Client(['base_uri' => 'http://localhost/', 'http_errors' => false]))->get('/sitemap.xml');
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringStartsWith('application/xml', $response->getHeaderLine('Content-Type'));

        $urlset = simplexml_load_string((string) $response->getBody());
        $this->assertNotFalse($urlset, 'Valid XML');
        $paths = [];
        foreach ($urlset->children() as $url) {
            $paths[] = parse_url((string) $url->loc, PHP_URL_PATH) . (parse_url((string) $url->loc, PHP_URL_QUERY) ? '?' . parse_url((string) $url->loc, PHP_URL_QUERY) : '');
        }

        foreach (['/', '/views/guest/documentation', '/views/guest/documentation/ScrumMaster-StepByStep',
                     '/views/guest/documentation/MCP-StepByStep', '/views/guest/documentation/Skills-StepByStep', '/views/guest/faq', '/views/guest/pricing',
                     '/views/guest/about', '/views/guest/contact', '/views/guest/changelog', '/views/guest/privacy',
                     '/views/guest/terms', '/views/users/signup'] as $page) {
            $this->assertContains($page, $paths);
            $this->assertContains(rtrim($page, '/') . ($page === '/' ? '/' : '') . '?lang=fr', $paths);
        }
        foreach ($paths as $path) {
            $this->assertDoesNotMatchRegularExpression('#^/(api|health|oauth|dev)|^/views/(teams|organizations|surveys|poker)|^/views/users/(?!signup)#', $path);
        }
    }

    #[Test]
    public function robots(): void
    {
        $robots = file_get_contents(dirname(__DIR__, 2) . '/public/robots.txt');

        $this->assertStringContainsString("\nSitemap: https://www.smileagile.io/sitemap.xml", $robots);
    }

}
