<?php
/**
 * Class JqueryShorthandsTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class JqueryShorthandsTest
 *
 * No jQuery event shorthand in the app's scripts (deprecated since jQuery 3.3): `.on('click', ...)` to bind,
 * `.trigger('click')` to trigger, a native call on a DOM element (`this.focus()`). The classes' own methods
 * (`new Team().submit()`) aren't shorthands: only a handler passed, or a trigger on a jQuery selection, is one
 *
 * @package Tests\UnitTests
 */
class JqueryShorthandsTest extends UnitTest
{

    /** The events jQuery has a shorthand for */
    private const string EVENTS = 'blur|focus|focusin|focusout|resize|scroll|click|dblclick|mousedown|mouseup|mousemove'
        . '|mouseover|mouseout|mouseenter|mouseleave|change|select|submit|keydown|keypress|keyup|contextmenu|hover';

    /** The libraries' scripts, not the app's */
    private const array VENDOR_SCRIPTS = ['bulma-accordion.js', 'bulma-carousel.js', 'clipboard.js'];

    /**
     * The app's scripts (not their .min, nor the libraries'): no shorthand bound nor triggered
     */
    #[Test]
    public function scripts(): void
    {
        $patterns = [
            //--- A handler bound: `.click(function`, `.click((event) =>`, `.click(event =>`
            '/\.(?:' . self::EVENTS . ')\(\s*(?:function\b|\([^()]*\)\s*=>|\w+\s*=>)/',
            //--- Triggered on a selection: `$('#email').focus()`, `$(this).parents('.field').click()`
            '/\$\([^;\n]*?\.(?:' . self::EVENTS . ')\(\)/',
        ];

        $found = [];
        foreach ($this->appScripts() as $path) {
            $code = (string) file_get_contents($path);
            foreach ($patterns as $pattern) {
                preg_match_all($pattern, $code, $matches, PREG_OFFSET_CAPTURE);
                foreach ($matches[0] as [$text, $offset]) {
                    $line = substr_count(substr($code, 0, $offset), "\n") + 1;
                    $found[] = basename($path) . ":$line: " . trim($text);
                }
            }
        }

        $this->assertSame([], $found);
    }

    /**
     * The app's scripts
     *
     * @return list<string>
     */
    private function appScripts(): array
    {
        $paths = glob(dirname(__DIR__, 2) . '/public/assets/js/*.js') ?: [];

        return array_values(array_filter(
            $paths,
            static fn(string $path): bool => !str_ends_with($path, '.min.js')
                && !str_starts_with(basename($path), 'jquery-')
                && !in_array(basename($path), self::VENDOR_SCRIPTS, true)
        ));
    }

}
