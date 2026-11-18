<?php
/**
 * Class SitemapTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Auth\Acl;
use Guest\Sitemap;
use PHPUnit\Framework\Attributes\Test;
use Slim\Interfaces\RouteInterface;
use Tests\Core\UnitTest;

/**
 * Class SitemapTest
 *
 * The pages of the sitemap: a guest's views without placeholder, allowed by robots.txt; each in English and French
 *
 * @package Tests\UnitTests
 */
class SitemapTest extends UnitTest
{

    /** @var string A robots.txt: another robot's rules are ignored, the longest rule wins */
    private const ROBOTS = <<<TXT
        User-agent: SomeBot
        Disallow: /views/guest

        User-agent: *
        Disallow: /views/users
        Allow: /views/users/signup
        Disallow: /views/guest/bugs # work in progress
        TXT;

    /**
     * A route
     *
     * @param string   $pattern
     * @param string   $permission
     * @param string[] $methods
     * @return RouteInterface
     */
    private function route(string $pattern, string $permission = Acl::PRIVILEGE_GUEST, array $methods = ['GET']): RouteInterface
    {
        $route = $this->createStub(RouteInterface::class);
        $route->method('getPattern')->willReturn($pattern);
        $route->method('getMethods')->willReturn($methods);
        $route->method('getArgument')->willReturnMap([['permission', null, $permission]]);

        return $route;
    }

    #[Test]
    public function paths(): void
    {
        $sitemap = new Sitemap([
            $this->route('/views/guest/faq'),
            $this->route('/views/guest/about'),
            $this->route('/'),
            $this->route('/views/users/signup'),
            $this->route('/views/users/auth'),                                // Disallowed
            $this->route('/views/guest/bugs'),                                // Disallowed
            $this->route('/views/surveys/{survey_uuid}/votes'),               // A placeholder
            $this->route('/views/teams', 'teams.canReadOwn'),                 // Not a guest's
            $this->route('/views/guest/contact', Acl::PRIVILEGE_GUEST, ['POST']), // Not read
            $this->route('/health'),                                          // Not a view
            $this->route('/oauth/authorize'),                                 // Not a view
        ], self::ROBOTS, 'https://www.smileagile.io');

        $this->assertSame(['/', '/views/guest/about', '/views/guest/faq', '/views/users/signup'], $sitemap->getPaths(), 'The home first, then sorted');
    }

    #[Test]
    public function xml(): void
    {
        $xml = (new Sitemap([$this->route('/views/guest/faq')], self::ROBOTS, 'https://www.smileagile.io'))->toXml();

        $urlset = simplexml_load_string($xml);
        $this->assertNotFalse($urlset, 'Valid XML');
        $this->assertSame('http://www.sitemaps.org/schemas/sitemap/0.9', $urlset->getNamespaces()['']);

        $urls = $urlset->children();
        $this->assertCount(2, $urls, 'English and French');
        $this->assertSame('https://www.smileagile.io/views/guest/faq', (string) $urls[0]->loc);
        $this->assertSame('https://www.smileagile.io/views/guest/faq?lang=fr', (string) $urls[1]->loc);

        foreach ($urls as $url) {
            $alternates = [];
            foreach ($url->children('http://www.w3.org/1999/xhtml') as $link) {
                $attributes = $link->attributes(); // Not namespaced, as their element
                $alternates[(string) $attributes['hreflang']] = (string) $attributes['href'];
            }
            $this->assertSame([
                'en'        => 'https://www.smileagile.io/views/guest/faq',
                'fr'        => 'https://www.smileagile.io/views/guest/faq?lang=fr',
                'x-default' => 'https://www.smileagile.io/views/guest/faq',
            ], $alternates, 'Each version lists both');
        }
    }

}
