<?php
/**
 * Class TicketNumbersTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class TicketNumbersTest
 *
 * No ticket number in the code's comments (f.e. `(#N)`): the commits and the pull requests carry them, the comment
 * says what and why. Only the comments are read: a ticket in a string (the changelog's search) is the app's text
 *
 * @package Tests\UnitTests
 */
class TicketNumbersTest extends UnitTest
{

    /** A ticket: `#` and 3 digits or more, not an HTML entity (`&#039;`) nor a word's end */
    private const string TICKET = '/(?<![&\w])#\d{3,}\b/';

    /** The libraries' scripts, not the app's */
    private const array VENDOR_SCRIPTS = ['bulma-accordion.js', 'bulma-carousel.js', 'clipboard.js'];

    /**
     * The PHP files: their comments and docblocks
     */
    #[Test]
    public function php(): void
    {
        $found = [];
        foreach ($this->files(['src/classes', 'scripts', 'tests', 'public'], 'php') as $path) {
            foreach (token_get_all((string) file_get_contents($path)) as $token) {
                if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                    $found = [...$found, ...$this->tickets($path, $token[2], $token[1])];
                }
            }
        }

        $this->assertSame([], $found);
    }

    /**
     * The templates: their Twig comments
     */
    #[Test]
    public function templates(): void
    {
        $this->assertSame([], $this->inComments($this->files(['src/templates'], 'html'), '/\{#.*?#\}/s'));
    }

    /**
     * The app's scripts (not their .min, nor the libraries'): their comments
     */
    #[Test]
    public function scripts(): void
    {
        $paths = array_filter(
            $this->files(['public/assets/js'], 'js'),
            fn(string $path): bool => !str_ends_with($path, '.min.js')
                && !str_starts_with(basename($path), 'jquery-')
                && !in_array(basename($path), self::VENDOR_SCRIPTS, true)
        );

        $this->assertSame([], $this->inComments($paths, '#/\*.*?\*/|//[^\n]*#s'));
    }

    /**
     * The database's scripts (the upgrades, a new install, the demo data): their comments
     */
    #[Test]
    public function sql(): void
    {
        $this->assertSame([], $this->inComments($this->files(['scripts/database'], 'sql'), '/--[^\n]*/'));
    }

    /**
     * The ticket numbers in the comments matched by a pattern
     *
     * @param string[] $paths
     * @return string[] `path:line: comment`
     */
    private function inComments(array $paths, string $comment): array
    {
        $found = [];
        foreach ($paths as $path) {
            $content = (string) file_get_contents($path);
            preg_match_all($comment, $content, $matches, PREG_OFFSET_CAPTURE);
            foreach ($matches[0] as [$text, $offset]) {
                $line = substr_count($content, "\n", 0, $offset) + 1;
                $found = [...$found, ...$this->tickets($path, $line, $text)];
            }
        }

        return $found;
    }

    /**
     * The lines of a comment that hold a ticket number
     *
     * @return string[] `path:line: the line`
     */
    private function tickets(string $path, int $line, string $comment): array
    {
        $found = [];
        foreach (explode("\n", $comment) as $i => $text) {
            if (preg_match(self::TICKET, $text)) {
                $found[] = substr($path, strlen($this->root()) + 1) . ':' . ($line + $i) . ': ' . trim($text);
            }
        }

        return $found;
    }

    /**
     * The files of some folders, by extension (the dependencies left out)
     *
     * @param string[] $folders From the project's root
     * @return string[]
     */
    private function files(array $folders, string $extension): array
    {
        $paths = [];
        foreach ($folders as $folder) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->root() . '/' . $folder, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($files as $file) {
                $path = $file->getPathname();
                if ($file->getExtension() === $extension && !preg_match('#/(vendor|node_modules)/#', $path)) {
                    $paths[] = $path;
                }
            }
        }
        sort($paths);

        return $paths;
    }

    /**
     * The project's root
     */
    private function root(): string
    {
        return dirname(__DIR__, 2);
    }

}
