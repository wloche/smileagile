<?php
/**
 * Class ChangelogTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Guest\Changelog;
use Guest\ChangelogSection;
use PHPUnit\Framework\Attributes\Test;
use SplFileInfo;
use Tests\Core\UnitTest;

/**
 * Class ChangelogTest
 *
 * Keep a Changelog's six change types (Added, Changed, Deprecated, Removed, Fixed, Security): each one a part of its
 * release, not of its description; the Unreleased section, not a release
 *
 * @package Tests\UnitTests
 */
class ChangelogTest extends UnitTest
{

    /** @var string A changelog, a release with every type */
    private const CHANGELOG = <<<MD
        # Changelog

        The preamble.

        ## [Unreleased]
        - [#8]: an idea | security

        ## [1.7.x] - 2026-11-02
        > A summary

        ### Added
        - [#1]: an addition | MCP, Skills, bug, security, teams

        ### Changed
        - [#2]: a change

        ### Deprecated
        - [#3]: a deprecation

        ### Removed
        - [#4]: **Breaking:** a removal

        ### Fixed
        - [#5]: a fix

        ### Security
        - [#6]: CVE-2026-0001: a vulnerability

        ## [1.6.x] - 2026-10-27

        ### Fixed
        - [#7]: an older fix

        [Unreleased]: https://github.com/wloche/smileagile/compare/v1.7.0...HEAD
        MD;

    /**
     * Every type in its part, its issue linked; the description keeps the summary only
     */
    #[Test]
    public function changeTypes(): void
    {
        $release = $this->releases()[0];

        $this->assertSame('1.7.x', $release->getVersion());
        $parts = [
            1 => $release->getAdded(),
            2 => $release->getChanged(),
            3 => $release->getDeprecated(),
            4 => $release->getRemoved(),
            5 => $release->getFixed(),
            6 => $release->getSecurity(),
        ];
        foreach ($parts as $issue => $part) {
            $this->assertStringContainsString('issues/' . $issue . '"', $part, (string) $issue);
            $this->assertCount(1, array_filter($parts, fn ($p) => str_contains($p, 'issues/' . $issue . '"')), (string) $issue);
        }
        $this->assertStringContainsString('A summary', $release->getDescription());
        $this->assertStringNotContainsString('issues/', $release->getDescription());
    }

    /**
     * The tags' colors: the AI features (MCP, Skills) in purple, a bug in red, security in amber, the others dark
     */
    #[Test]
    public function tags(): void
    {
        $added = $this->releases()[0]->getAdded();

        $this->assertStringContainsString('<span class="tag is-ai">MCP</span>', $added);
        $this->assertStringContainsString('<span class="tag is-ai">Skills</span>', $added);
        $this->assertStringContainsString('<span class="tag is-danger">bug</span>', $added);
        $this->assertStringContainsString('<span class="tag is-warning">security</span>', $added);
        $this->assertStringContainsString('<span class="tag is-dark">teams</span>', $added);
    }

    /**
     * A change breaking the versioned interface (`**Breaking:**`): the danger tag, its icon
     */
    #[Test]
    public function breaking(): void
    {
        $removed = $this->releases()[0]->getRemoved();

        $this->assertStringContainsString('<span class="tag is-danger is-breaking"><span class="icon is-small"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i></span><span>Breaking</span></span> a removal', $removed);
        $this->assertStringNotContainsString('<strong>', $removed);
    }

    /**
     * A release without these types: none of them
     */
    #[Test]
    public function missingTypes(): void
    {
        $release = $this->releases()[1];

        $this->assertTrue($release->hasFixed());
        $this->assertFalse($release->hasDeprecated());
        $this->assertFalse($release->hasRemoved());
        $this->assertFalse($release->hasSecurity());
    }

    /**
     * The Unreleased section, its heading a link (defined) or not: its entries rendered as a release's, the releases
     * after it
     */
    #[Test]
    public function unreleased(): void
    {
        $linked = self::changelog(self::CHANGELOG);
        $plain = self::changelog(str_replace('## [Unreleased]', '## Unreleased', self::CHANGELOG));

        foreach (['linked' => $linked, 'plain' => $plain] as $heading => $changelog) {
            $unreleased = $changelog->getUnreleased();
            $this->assertStringContainsString('issues/8"', $unreleased, $heading);
            $this->assertStringContainsString('<span class="tag is-warning">security</span>', $unreleased, $heading);
            $this->assertStringNotContainsString('older fix', $unreleased, $heading);

            $releases = $changelog->getReleases();
            $this->assertCount(2, $releases, $heading);
            $this->assertSame('1.7.x', $releases[0]->getVersion(), $heading);
            $this->assertTrue($releases[0]->getIsLast(), $heading);
        }
    }

    /**
     * The release's day in the locale's date format (its `%x`), as strftime() wrote it: its numbers, its separators
     */
    #[Test]
    public function localeDay(): void
    {
        $release = $this->releases()[0];
        $previous = setlocale(LC_ALL, '0');
        try {
            foreach ([
                'C.UTF-8' => '11/02/26', 'en_US.utf8' => '11/02/2026', 'fr_FR.utf8' => '02/11/2026',
                'de_DE.utf8' => '02.11.2026', 'hi_IN.utf8' => '2/11/26', 'sr_RS.utf8' => '02.11.2026.',
            ] as $locale => $expected) {
                if (setlocale(LC_ALL, $locale) === false) {
                    $this->fail("$locale not installed");
                }
                $this->assertSame($expected, $release->getLocaleDay(), $locale);
            }
        } finally {
            setlocale(LC_ALL, $previous ?: 'C');
        }
    }

    /**
     * @return ChangelogSection[] The releases of {@link self::CHANGELOG}
     */
    private function releases(): array
    {
        return self::changelog(self::CHANGELOG)->getReleases();
    }

    /**
     * @param string $markdown A CHANGELOG.md
     * @return Changelog It, parsed
     */
    private static function changelog(string $markdown): Changelog
    {
        $path = tempnam(sys_get_temp_dir(), 'changelog-test-');
        file_put_contents($path, $markdown);
        try {
            return (new Changelog(new SplFileInfo($path)))->parse();
        } finally {
            unlink($path);
        }
    }

}
