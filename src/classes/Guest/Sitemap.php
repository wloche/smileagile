<?php
/**
 * Class Sitemap
 *
 * @package Guest
 */

declare(strict_types=1);

namespace Guest;

use Auth\Acl;
use Slim\Interfaces\RouteInterface;

/**
 * Class Sitemap
 *
 * The sitemap for the search engines (/sitemap.xml), built from the routes: a new public page is in it, no list to
 * keep. A page is in it when it is
 * - read by a guest (GET, the guest permission), with no placeholder in its path (f.e. not a survey's vote page)
 * - the home or a view (/views/...): not the API, the OAuth or the dev tools
 * - allowed by robots.txt: a page the search engines must not crawl is not proposed to them either
 *
 * Each page in English (its URL) and in French (`?lang=fr`, as layout-alternate.html), each one listing both.
 *
 * @see https://www.sitemaps.org/protocol.html
 * @see https://developers.google.com/search/docs/specialty/international/localized-versions#sitemap
 *
 * @package Guest
 */
final class Sitemap
{

    /** @var string[] The pages' paths, the home first */
    private array $paths;

    /**
     * @param iterable<RouteInterface> $routes    The application's routes
     * @param string                   $robotsTxt The content of robots.txt
     * @param string                   $baseUrl   F.e. https://www.smileagile.io
     */
    public function __construct(iterable $routes, string $robotsTxt, private readonly string $baseUrl)
    {
        [$allowed, $disallowed] = self::rules($robotsTxt);

        $paths = [];
        foreach ($routes as $route) {
            $path = $route->getPattern();
            if (in_array('GET', $route->getMethods(), true)
                && $route->getArgument('permission') === Acl::PRIVILEGE_GUEST
                && !str_contains($path, '{')
                && ($path === '/' || str_starts_with($path, '/views/'))
                && self::isAllowed($path, $allowed, $disallowed)) {
                $paths[$path] = $path;
            }
        }
        usort($paths, static fn(string $a, string $b): int => [$a !== '/', $a] <=> [$b !== '/', $b]);
        $this->paths = $paths;
    }

    /**
     * The pages' paths
     *
     * @return string[]
     */
    public function getPaths(): array
    {
        return $this->paths;
    }

    /**
     * The sitemap, in XML
     *
     * @return string
     */
    public function toXml(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($this->paths as $path) {
            $english = $this->baseUrl . $path;
            $french = $english . '?lang=fr';
            $links = self::link('en', $english) . self::link('fr', $french) . self::link('x-default', $english);
            foreach ([$english, $french] as $url) {
                $xml .= "  <url>\n    <loc>" . self::escape($url) . "</loc>\n" . $links . "  </url>\n";
            }
        }

        return $xml . "</urlset>\n";
    }

    /**
     * A version of the page in another language
     *
     * @param string $language F.e. "fr", or "x-default"
     * @param string $url
     * @return string
     */
    private static function link(string $language, string $url): string
    {
        return '    <xhtml:link rel="alternate" hreflang="' . $language . '" href="' . self::escape($url) . '"/>' . "\n";
    }

    /**
     * @param string $value
     * @return string
     */
    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * The Allow and Disallow paths of robots.txt, for every robot (`User-agent: *`)
     *
     * @param string $robotsTxt
     * @return string[][] [allowed, disallowed]
     */
    private static function rules(string $robotsTxt): array
    {
        $allowed = $disallowed = [];
        $forAll = false;
        foreach (preg_split('/\R/', $robotsTxt) as $line) {
            $line = trim(preg_replace('/#.*/', '', $line));
            if (!str_contains($line, ':')) {
                continue;
            }
            [$field, $value] = array_map('trim', explode(':', $line, 2));
            $field = strtolower($field);
            if ($field === 'user-agent') {
                $forAll = $value === '*';
            } elseif ($forAll && $value !== '' && $field === 'allow') {
                $allowed[] = $value;
            } elseif ($forAll && $value !== '' && $field === 'disallow') {
                $disallowed[] = $value;
            }
        }

        return [$allowed, $disallowed];
    }

    /**
     * Allowed by robots.txt: the longest matching path wins, Allow when equal (as Google)
     *
     * @param string   $path
     * @param string[] $allowed
     * @param string[] $disallowed
     * @return bool
     */
    private static function isAllowed(string $path, array $allowed, array $disallowed): bool
    {
        //--- The length of the longest rule matching the path, -1 when none does
        $longest = static fn(array $rules): int => max(-1, ...array_map(
            static fn(string $rule): int => str_starts_with($path, $rule) ? strlen($rule) : -1,
            $rules
        ));

        return $longest($allowed) >= $longest($disallowed);
    }

}
