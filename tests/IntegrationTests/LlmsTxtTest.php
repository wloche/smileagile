<?php
/**
 * Class LlmsTxtTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Auth\Acl;
use Guest\LlmsTxt;
use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class LlmsTxtTest
 *
 * The site's index for the AI agents (/llms.txt, Guest\LlmsTxt): the convention's form (llmstxt.org), its links
 * absolute and answering, each documentation guide listed, nothing that needs a sign-in; robots.txt points to it
 *
 * @package Tests\IntegrationTests
 */
class LlmsTxtTest extends IntegrationTest
{

    /** @var array<string, int> The links that aren't pages, and their answer: the MCP server without a token */
    private const array NOT_PAGES = ['/mcp' => 401];

    /**
     * Served: Markdown, cached a day as the other guest pages
     */
    #[Test]
    public function served(): void
    {
        $response = self::guest()->get('/llms.txt');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('text/markdown; charset=utf-8', $response->getHeaderLine('Content-Type'));
        $this->assertSame('public, max-age=86400', $response->getHeaderLine('Cache-Control'));
    }

    /**
     * The convention's form: the H1 first, the summary (a blockquote), the sections (H2), "Optional" last; its links a
     * list, absolute (the address it's reached at), described
     */
    #[Test]
    public function form(): void
    {
        $markdown = (string) self::guest()->get('/llms.txt')->getBody();
        $lines = explode("\n", $markdown);

        $this->assertSame('# SmileAgile', $lines[0]);
        $this->assertStringStartsWith('> ', $lines[2], 'The summary');
        $this->assertSame(1, preg_match_all('/^# /m', $markdown), 'One H1');
        preg_match_all('/^## (.+)$/m', $markdown, $sections);
        $this->assertSame(['MCP server', 'Skills', 'REST API', 'Documentation', 'Optional'], $sections[1]);

        preg_match_all('/^- \[([^\]]+)\]\(([^)]+)\): (.+)$/m', $markdown, $links);
        $this->assertSame(count(LlmsTxt::getPaths()), count($links[0]), 'Each entry a link, described');
        foreach ($links[2] as $url) {
            $this->assertStringStartsWith('http://localhost/', $url, 'Absolute: the address it is reached at');
        }
        $this->assertDoesNotMatchRegularExpression('/<[a-z_]+>/i', $markdown, 'No placeholder in angle brackets');
    }

    /**
     * Its links answer: the pages, the descriptions, the skills (their zip, redirected); the MCP server asks a token
     */
    #[Test]
    public function linksAnswer(): void
    {
        foreach (LlmsTxt::getPaths() as $path) {
            $status = self::guest()->get($path, ['allow_redirects' => true])->getStatusCode();
            $this->assertSame(self::NOT_PAGES[$path] ?? 200, $status, $path);
        }
    }

    /**
     * Each documentation guide listed (a new one gets its entry), no page that needs a sign-in
     */
    #[Test]
    public function everyGuideListed(): void
    {
        $paths = LlmsTxt::getPaths();
        $guest = [];
        foreach ((new \Core\App())->get()->getRouteCollector()->getRoutes() as $route) {
            if ($route->getArgument('permission') === Acl::PRIVILEGE_GUEST) {
                $guest[] = $route->getPattern();
            }
            if (str_starts_with($route->getPattern(), '/views/guest/documentation') || $route->getPattern() === '/views/guest/faq') {
                $this->assertContains($route->getPattern(), $paths, 'A guide not listed in Guest\LlmsTxt');
            }
        }

        foreach ($paths as $path) {
            $this->assertTrue(in_array($path, $guest, true) || isset(self::NOT_PAGES[$path]) || str_starts_with($path, '/openapi.'), "$path: a guest page");
        }
    }

    /**
     * robots.txt points to it (a comment: the convention has no directive)
     */
    #[Test]
    public function robotsTxt(): void
    {
        $robots = (string) file_get_contents(dirname(__DIR__, 2) . '/public/robots.txt');

        $this->assertMatchesRegularExpression('#^\# .*https://www\.smileagile\.io/llms\.txt$#m', $robots);
    }

    /**
     * A client without cookies
     *
     * @return Client
     */
    private static function guest(): Client
    {
        return new Client(['base_uri' => 'http://localhost/', 'http_errors' => false, 'allow_redirects' => false]);
    }

}
