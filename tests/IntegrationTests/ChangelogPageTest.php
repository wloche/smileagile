<?php
/**
 * Class ChangelogPageTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class ChangelogPageTest
 *
 * The changelog page (Guest\Changelog, changelog.html) reads CHANGELOG.md, written as Keep a Changelog says: its
 * preamble (the conventions it follows), then a release per version heading. A change to the file's format keeps the
 * page whole.
 *
 * @package Tests\IntegrationTests
 */
class ChangelogPageTest extends IntegrationTest
{

    /**
     * The preamble: Keep a Changelog's version, Semantic Versioning and the interface it covers
     */
    #[Test]
    public function preamble(): void
    {
        $page = self::page();

        $this->assertStringContainsString('href="https://keepachangelog.com/en/2.0.0/"', $page);
        $this->assertStringContainsString('href="https://semver.org/spec/v2.0.0.html"', $page);
        $this->assertStringContainsString("the MCP server's tools", $page);
    }

    /**
     * The credits: the maintainer, the default author, named once in the preamble; an external contributor
     * (`by @handle`) linked on their entries
     */
    #[Test]
    public function credits(): void
    {
        $file = (string) file_get_contents(dirname(__DIR__, 2) . '/CHANGELOG.md');
        $this->assertSame(0, preg_match_all('/^- .*@wloche/m', $file));
        $this->assertGreaterThan(0, preg_match_all('/ by @([a-z\d-]+) \|/im', $file, $handles));

        $page = self::page();
        $this->assertStringContainsString('<a href="https://github.com/wloche" rel="noreferrer" target="_blank" class="is-link">@wloche</a>', $page);
        foreach (array_unique($handles[1]) as $handle) {
            $this->assertStringContainsString('by <a href="https://github.com/' . $handle . '" rel="noreferrer" target="_blank" class="is-link">@' . $handle . '</a>', $page, $handle);
        }
    }

    /**
     * Every version heading of the file (`## [x.y.z] - YYYY-MM-DD`): a release on the page
     */
    #[Test]
    public function releases(): void
    {
        preg_match_all('/^## \[([0-9]+\.[0-9]+\.[0-9a-z]+)\] - /m', (string) file_get_contents(dirname(__DIR__, 2) . '/CHANGELOG.md'), $versions);
        $this->assertNotEmpty($versions[1]);

        $page = self::page();
        foreach ($versions[1] as $version) {
            $this->assertStringContainsString('[' . $version . '] - ', $page, $version);
        }
    }

    /**
     * The Unreleased section (`## [Unreleased]`, a link on GitHub): its entries' issues linked as a release's; empty
     * (right after a release), not shown
     */
    #[Test]
    public function unreleased(): void
    {
        $this->assertSame(1, preg_match('/^## \[Unreleased\]\n(.*?)\n## /ms', (string) file_get_contents(dirname(__DIR__, 2) . '/CHANGELOG.md'), $section));
        preg_match_all('/\[#([0-9]+)\]/', $section[1], $issues);

        $page = self::page();
        if ($issues[1] === []) {
            $this->assertStringNotContainsString('fa-lightbulb', $page);
        }
        foreach ($issues[1] as $issue) {
            $this->assertStringContainsString('<a href="https://github.com/wloche/smileagile/issues/' . $issue . '" rel="noreferrer" target="_blank" class="is-link">#' . $issue . '</a>', $page, $issue);
        }
    }

    /**
     * Every milestone link of the file: on the page, opening in a new tab, as the issues' links
     */
    #[Test]
    public function milestones(): void
    {
        preg_match_all('/\[([^\]]+)\]\((https:\/\/github\.com\/[^)]+\/milestone\/[0-9]+)\)/', (string) file_get_contents(dirname(__DIR__, 2) . '/CHANGELOG.md'), $links, PREG_SET_ORDER);
        $this->assertNotEmpty($links);

        $page = self::page();
        foreach ($links as [, $text, $link]) {
            $this->assertStringContainsString('<a href="' . $link . '" rel="noreferrer" target="_blank" class="is-link">' . $text . '</a>', $page, $link);
        }
    }

    /**
     * Every issue of a release's summary (an epic): a link, as the entries' issues
     */
    #[Test]
    public function summaryIssues(): void
    {
        preg_match_all('/^> .*?#([0-9]+)/m', (string) file_get_contents(dirname(__DIR__, 2) . '/CHANGELOG.md'), $issues);
        $this->assertNotEmpty($issues[1]);

        $page = self::page();
        foreach ($issues[1] as $issue) {
            $this->assertStringContainsString('<a href="https://github.com/wloche/smileagile/issues/' . $issue . '" rel="noreferrer" target="_blank" class="is-link">#' . $issue . '</a>', $page, $issue);
        }
    }

    /**
     * Every change type of the file (`### Security`): a part of its release on the page
     */
    #[Test]
    public function changeTypes(): void
    {
        preg_match_all('/^### (.+)$/m', (string) file_get_contents(dirname(__DIR__, 2) . '/CHANGELOG.md'), $types);
        $types = array_unique($types[1]);
        $this->assertContains('Security', $types);
        $this->assertContains('Removed', $types);

        $page = self::page();
        foreach ($types as $type) {
            $this->assertStringContainsString('<p class="subtitle is-5">' . $type . '</p>', $page, $type);
        }
    }

    /**
     * The search: its field and its words (English, French); its query (?q=) read by the script only, never written in
     * the page
     */
    #[Test]
    public function search(): void
    {
        $page = self::page();
        $this->assertStringContainsString('<input class="input" type="search" id="changelog-search"', $page);
        $this->assertStringContainsString('<script type="application/json" id="changelog-i18n">', $page);
        $this->assertSame(1, preg_match('/<script type="application\/json" id="changelog-i18n">(.*?)<\/script>/', self::page('?lang=fr'), $i18n));
        $this->assertSame('Aucune entrée trouvée', json_decode($i18n[1], true)['nothing']);

        $page = self::page('?q=' . urlencode('<b>x</b>'));
        $this->assertStringNotContainsString('<b>x</b>', $page);
    }

    /**
     * The table of contents, built from the file: every series from 1.x on, every year of the 0.x history (its newest
     * release); each link to a release of the page
     */
    #[Test]
    public function tableOfContents(): void
    {
        preg_match_all('/^## \[([0-9]+)\.([0-9]+)\.x\] - ([0-9]{4})-/m', (string) file_get_contents(dirname(__DIR__, 2) . '/CHANGELOG.md'), $headings, PREG_SET_ORDER);
        $series = [];
        $years = [];
        foreach ($headings as [, $major, $minor, $year]) {
            if ($major === '0') {
                $years[$year] ??= "0.$minor.x";
            } else {
                $series[] = "$major.$minor.x";
            }
        }
        $this->assertNotEmpty($series);
        $this->assertNotEmpty($years);

        $page = self::page();
        $this->assertSame(1, preg_match('/<nav class="docs-toc changelog-toc".*?<\/nav>/s', $page, $toc));
        foreach ($series as $version) {
            $this->assertStringContainsString('<a href="#' . $version . '">' . $version . '</a>', $toc[0], $version);
        }
        foreach ($years as $year => $version) {
            $this->assertStringContainsString('<a href="#' . $version . '">' . $year . '</a>', $toc[0], (string) $year);
        }
        preg_match_all('/href="#([^"]+)"/', $toc[0], $links);
        foreach (array_unique($links[1]) as $id) {
            $this->assertStringContainsString('id="' . $id . '"', $page, $id);
        }
    }

    /**
     * The references defined at the bottom of the file (`[X.Y.x]: …/compare/…`, `[#N]: …/issues/N`): not shown,
     * and an issue linked once, never a link in a link
     */
    #[Test]
    public function referenceDefinitions(): void
    {
        $page = self::page();

        $this->assertStringNotContainsString(']: https://github.com/wloche/smileagile/', $page);
        $this->assertDoesNotMatchRegularExpression('/<a [^>]*>[^<]*<a /', $page);
        $this->assertStringContainsString('<a href="https://github.com/wloche/smileagile/issues/1071" rel="noreferrer" target="_blank" class="is-link">#1071</a>', $page);
    }

    /**
     * @param string $query Its query string (`?lang=fr`)
     * @return string The changelog page
     */
    private static function page(string $query = ''): string
    {
        $response = (new Client(['base_uri' => 'http://localhost/', 'http_errors' => false]))->get('/views/guest/changelog' . $query);
        self::assertEquals(200, $response->getStatusCode());

        return (string) $response->getBody();
    }

}
