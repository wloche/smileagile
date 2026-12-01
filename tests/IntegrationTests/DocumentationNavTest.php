<?php
/**
 * Class DocumentationNavTest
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
 * Class DocumentationNavTest
 *
 * The documentation: one main page (/views/guest/documentation) and its sub pages (the guides, the FAQ), each with:
 * - the bar recalling the documentation (documentation-nav.html), its own entry current; no "back" link anymore
 * - its own sharing tags: its image (scripts/og-images, in its language) and its description
 *
 * @package Tests\IntegrationTests
 */
class DocumentationNavTest extends IntegrationTest
{

    /** @var string[] The bar's entries, in its order */
    private const ENTRIES = [
        '/views/guest/documentation', '/views/guest/documentation/ScrumMaster-StepByStep',
        '/views/guest/documentation/MCP-StepByStep', '/views/guest/documentation/Skills-StepByStep',
        '/views/guest/documentation/API', '/views/guest/faq',
    ];

    /**
     * @return array [the sub page, its sharing image's page]
     */
    public static function pagesProvider(): array
    {
        return [
            'Scrum Master'  => ['/views/guest/documentation/ScrumMaster-StepByStep', 'scrum-master'],
            'AI assistants' => ['/views/guest/documentation/MCP-StepByStep', 'ai-assistants'],
            'AI skills'     => ['/views/guest/documentation/Skills-StepByStep', 'skills'],
            'API reference' => ['/views/guest/documentation/API', 'documentation'],
            'FAQ'           => ['/views/guest/faq', 'faq'],
        ];
    }

    /**
     * A sub page: the bar, its entries in order, its own current; its sharing image and description, in both languages
     *
     * @param string $path
     * @param string $ogPage
     */
    #[Test]
    #[DataProvider('pagesProvider')]
    public function subPage(string $path, string $ogPage): void
    {
        foreach (['en', 'fr'] as $language) {
            $page = self::page("$path?lang=$language");

            $this->assertSame(1, substr_count($page, '<nav class="docs-nav"'), "$path, $language: the bar");
            preg_match('#<nav class="docs-nav"[^>]*>(.*?)</nav>#s', $page, $nav);
            preg_match_all('#href="([^"]+)"#', $nav[1], $links);
            $this->assertEquals(self::ENTRIES, $links[1], "$path, $language: its entries");
            preg_match_all('#href="([^"]+)" aria-current="page"#', $nav[1], $current);
            $this->assertEquals([$path], $current[1], "$path, $language: its own entry current");
            $this->assertStringNotContainsString('fa-arrow-left', $page, "$path, $language: no back link");

            $image = "og-SmileAgile-v5-$ogPage-$language.png";
            $this->assertStringContainsString('<meta property="og:image" content="https://www.smileagile.io/assets/images/' . $image . '" />', $page, "$path, $language");
            $this->assertFileExists(dirname(__DIR__, 2) . '/public/assets/images/' . $image);
            $this->assertNotSame(SeoTest::DEFAULT_DESCRIPTION[$language], html_entity_decode(self::description($page), ENT_QUOTES), "$path, $language: its own description");
        }
    }

    /**
     * The main page: its start boxes, the bar's entries, not the bar
     */
    #[Test]
    public function mainPage(): void
    {
        $page = self::page('/views/guest/documentation');

        $this->assertStringNotContainsString('class="docs-nav"', $page);
        //--- The boxes: the bar's entries, in its order (the documentation itself aside)
        $start = (int) strpos($page, 'id="get-started"');
        $boxes = substr($page, $start, (int) strpos($page, 'class="docs-toc"', $start) - $start);
        preg_match_all('#<a class="box docs-start[^"]*" href="([^"]+)"#', $boxes, $links);
        $this->assertEquals(array_slice(self::ENTRIES, 1), $links[1], 'A box per entry of the bar');
    }

    /**
     * @param string $page
     *
     * @return string Its description (meta)
     */
    private static function description(string $page): string
    {
        preg_match('#<meta name="description" content="([^"]*)" />#', $page, $description);

        return $description[1] ?? '';
    }

    /**
     * @param string $path
     *
     * @return string A guest's page
     */
    private static function page(string $path): string
    {
        return (string) (new Client(['base_uri' => 'http://localhost/', 'http_errors' => false]))->get($path)->getBody();
    }

}
