<?php
/**
 * Class LanguageLinksTest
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
 * Class LanguageLinksTest
 *
 * The footer's language switch (layout.html): a link per other language, `?lang=xx` relative to the page, crawlable
 * (every page links to its versions in the other languages, the French ones' canonical address); the current one not a
 * link. The vote page: its 8 languages in a selector.
 *
 * @package Tests\IntegrationTests
 */
class LanguageLinksTest extends IntegrationTest
{

    /**
     * An English page links to its French version, a French page back to English; the current language isn't a link
     */
    #[Test]
    public function guestPage(): void
    {
        $english = self::switch('/views/guest/about');
        $this->assertEquals(['fr'], array_keys($english['links']));
        $this->assertEquals('?lang=fr', $english['links']['fr']);
        $this->assertEquals('English', $english['current']);

        $french = self::switch('/views/guest/about?lang=fr');
        $this->assertEquals(['en' => '?lang=en'], $french['links']);
        $this->assertEquals('Français', $french['current']);

        //--- The French version's canonical address: the one the English page links to
        $page = self::page('/views/guest/about?lang=fr');
        $this->assertStringContainsString('<link rel="canonical" href="https://www.smileagile.io/views/guest/about?lang=fr" />', $page);

        //--- No JavaScript needed: no clickable list item left
        $this->assertDoesNotMatchRegularExpression('#<li value="#', self::page('/views/guest/about'));
    }

    /**
     * The vote page: its 8 languages in a selector (not indexed: no link needed), in their codes' order, the current one
     * selected, its label in the page's language; no list of links
     */
    #[Test]
    public function votePage(): void
    {
        $uuid = Env::getDb()->query('SELECT uuid FROM survey WHERE is_closed = 0 LIMIT 1')->fetchColumn();
        if ($uuid === false) {
            $this->markTestSkipped('No open survey');
        }

        foreach (['de' => 'Sprache', 'te' => 'భాష'] as $language => $label) {
            $page = self::page("/views/surveys/$uuid/votes?lang=$language");
            $this->assertStringNotContainsString('<ul id="languages">', $page, "$language: no list");
            $this->assertStringContainsString('<label class="is-sr-only" for="language-select-lang">' . $label . '</label>', $page, "$language: its label");

            preg_match('#<select id="language-select-lang" name="lang">(.*?)</select>#s', $page, $select);
            preg_match_all('#<option value="([a-z]+)" lang="[a-z]+"( selected)?>#', $select[1] ?? '', $options, PREG_SET_ORDER);
            $this->assertEquals(['de', 'en', 'es', 'fr', 'hi', 'ru', 'sr', 'te'], array_column($options, 1), "$language: the 8, in order");
            $selected = array_values(array_filter($options, fn(array $option): bool => ($option[2] ?? '') !== ''));
            $this->assertEquals([$language], array_column($selected, 1), "$language: selected");
        }
    }

    /**
     * The footer's switch: its links (by hreflang) and its current language
     *
     * @param string $path
     *
     * @return array{links: array<string, string>, current: string|null}
     */
    private static function switch(string $path): array
    {
        preg_match('#<ul id="languages">(.*?)</ul>#s', self::page($path), $list);
        preg_match_all('#<a href="([^"]+)" hreflang="([a-z]+)"#', $list[1] ?? '', $links, PREG_SET_ORDER);
        preg_match('#<span aria-current="true"[^>]*>([^<]+)</span>#', $list[1] ?? '', $current);

        return ['links' => array_column($links, 1, 2), 'current' => $current[1] ?? null];
    }

    /**
     * @param string $path
     *
     * @return string A guest's page, without cookies
     */
    private static function page(string $path): string
    {
        return (string) (new Client(['base_uri' => 'http://localhost/', 'http_errors' => false]))->get($path)->getBody();
    }

}
