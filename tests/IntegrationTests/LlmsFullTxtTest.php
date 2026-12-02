<?php
/**
 * Class LlmsFullTxtTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Guest\Guides;
use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class LlmsFullTxtTest
 *
 * The documentation in full for the AI agents (/llms-full.txt): each guide (Guest\Guides, the MCP server's resources)
 * whole, in Markdown, in order; no navigation, no HTML, no relative link; in English whatever the visitor's language;
 * the privacy policy and the terms linked only; within a size an agent reads at once
 *
 * @package Tests\IntegrationTests
 */
class LlmsFullTxtTest extends IntegrationTest
{

    /** @var int Its size at most: beyond, decide what to leave out (about 25,000 tokens) */
    private const int MAX_BYTES = 100_000;

    /**
     * Served: Markdown, cached a day as the other guest pages, within its size
     */
    #[Test]
    public function served(): void
    {
        $response = self::guest()->get('/llms-full.txt');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('text/markdown; charset=utf-8', $response->getHeaderLine('Content-Type'));
        $this->assertSame('public, max-age=86400', $response->getHeaderLine('Cache-Control'));
        $this->assertLessThanOrEqual(self::MAX_BYTES, strlen((string) $response->getBody()), 'Its size: decide what to leave out');
    }

    /**
     * Each guide whole, in order: its title, its address, its content (the FAQ's questions, set outside its content)
     */
    #[Test]
    public function guides(): void
    {
        $markdown = (string) self::guest()->get('/llms-full.txt')->getBody();

        $this->assertStringStartsWith("# SmileAgile: the documentation in full\n\n> " . \Core\Product::SUMMARY, $markdown);
        preg_match_all('/^# (.+)\n\nSource: (\S+)$/m', $markdown, $guides);
        $this->assertSame(array_column(Guides::PAGES, 'title'), $guides[1]);
        $this->assertSame(array_map(static fn (string $path): string => "http://localhost$path", array_column(Guides::PAGES, 'path')), $guides[2]);

        //--- Its header, then the guides: each with its content
        $parts = preg_split('/^---\n\n(?=# )/m', $markdown) ?: [];
        $this->assertCount(count(Guides::PAGES) + 1, $parts);
        foreach (array_slice($parts, 1) as $guide) {
            $this->assertGreaterThan(1000, strlen($guide), 'A guide with its content: ' . strtok($guide, "\n"));
        }
        $this->assertStringContainsString('### Are the votes really anonymous?', $markdown, "The FAQ's questions");
        $this->assertStringContainsString('[shoe-prints] **Scrum Master: Step by step**', $markdown, 'An icon by its name');
    }

    /**
     * No navigation (the bar, the tables of contents, the jump links), no HTML, no relative link
     */
    #[Test]
    public function clean(): void
    {
        $markdown = (string) self::guest()->get('/llms-full.txt')->getBody();

        $this->assertStringNotContainsString('On this page', $markdown, 'No table of contents');
        $this->assertDoesNotMatchRegularExpression('/<(div|article|span|a|i|p|nav|button)[\s>]/', $markdown, 'No HTML');
        $this->assertDoesNotMatchRegularExpression('/\]\((\/|#)/', $markdown, 'No relative link');
        $this->assertDoesNotMatchRegularExpression('/\[(lg|xl|2x|fw)\]/', $markdown, 'An icon by its name, not its size');
    }

    /**
     * In English, whatever the visitor's language (its cookie, its browser's)
     */
    #[Test]
    public function english(): void
    {
        $french = (string) self::guest()->get('/llms-full.txt', ['headers' => ['Cookie' => 'lang=fr-FR', 'Accept-Language' => 'fr-FR']])->getBody();

        $this->assertStringContainsString('### Are the votes really anonymous?', $french);
        $this->assertStringNotContainsString('Tes questions', $french);
    }

    /**
     * The privacy policy and the terms linked only, not included; linked from /llms.txt
     */
    #[Test]
    public function linkedOnly(): void
    {
        $markdown = (string) self::guest()->get('/llms-full.txt')->getBody();

        $this->assertStringContainsString('http://localhost/views/guest/privacy', $markdown);
        $this->assertStringContainsString('http://localhost/views/guest/terms', $markdown);
        $this->assertDoesNotMatchRegularExpression('/^# (Privacy|Terms)/m', $markdown);

        $this->assertStringContainsString('(http://localhost/llms-full.txt)', (string) self::guest()->get('/llms.txt')->getBody());
    }

    /**
     * A client without cookies
     *
     * @return Client
     */
    private static function guest(): Client
    {
        return new Client(['base_uri' => 'http://localhost/', 'http_errors' => false]);
    }

}
