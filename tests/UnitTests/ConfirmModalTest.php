<?php
/**
 * Class ConfirmModalTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class ConfirmModalTest
 *
 * The confirmations in the app's modal (confirm.html, confirm.js), not the browser's box: no window.confirm() in the
 * scripts; a page asking (`data-confirm`) has the modal and its script
 *
 * @package Tests\UnitTests
 */
class ConfirmModalTest extends UnitTest
{

    /** @var string The project's root */
    private const ROOT = __DIR__ . '/../..';

    /**
     * No window.confirm() (nor a bare confirm(…)) left in the scripts
     */
    #[Test]
    public function noBrowserConfirmInTheScripts(): void
    {
        $found = [];
        foreach (glob(self::ROOT . '/public/assets/js/*.js') ?: [] as $path) {
            if (str_ends_with($path, '.min.js')) {
                continue;
            }
            //--- A method named confirm (User.confirm()) is not the browser's: called on an object, or declared; nor
            //--- `data-confirm (…)` in a comment
            if (preg_match('/\bwindow\.confirm\b|(?<![.\w$-])confirm\s*\(\s*[^)\s]/', (string) file_get_contents($path))) {
                $found[] = basename($path);
            }
        }
        $this->assertSame([], $found, 'Confirm.ask() or Confirm.askFor() (confirm.js) instead');
    }

    /**
     * A template asking (data-confirm) includes the modal and loads its script
     */
    #[Test]
    public function aPageAskingHasTheModal(): void
    {
        $pages = 0;
        foreach (glob(self::ROOT . '/src/templates/*.html') ?: [] as $path) {
            $template = (string) file_get_contents($path);
            if (!str_contains($template, 'data-confirm') || basename($path) === 'confirm.html') {
                continue;
            }
            $pages++;
            $name = basename($path);
            $this->assertStringContainsString("{% include 'confirm.html' %}", $template, "$name: the modal");
            $this->assertStringContainsString("asset('/assets/js/confirm.min.js')", $template, "$name: its script");
        }
        $this->assertGreaterThanOrEqual(3, $pages, "My Profile, a user's page, the users' list");
    }

}
