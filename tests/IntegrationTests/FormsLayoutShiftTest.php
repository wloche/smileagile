<?php
/**
 * Class FormsLayoutShiftTest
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
 * Class FormsLayoutShiftTest
 *
 * The forms drawn at load as their scripts leave them: nothing shown then hidden, nothing hidden then shown, so nothing
 * moves once they run (Lighthouse's Cumulative Layout Shift)
 *
 * @package Tests\IntegrationTests
 */
class FormsLayoutShiftTest extends IntegrationTest
{

    /**
     * The forms' pages
     *
     * @return string[][]
     */
    public static function formsProvider(): array
    {
        return [
            ['/views/users/auth'],
            ['/views/users/signup'],
            ['/views/users/forgotten-password'],
            ['/views/users/reset-password/an-unknown-token'],
        ];
    }

    /**
     * The messages a script shows (an error, a success) hidden from the start; the page's information and a message the
     * server means to show (an expired token) excepted
     *
     * @param string $page The form's page
     */
    #[Test]
    #[DataProvider('formsProvider')]
    public function messagesHiddenAtLoad(string $page): void
    {
        $response = self::guest()->get($page);
        $this->assertSame(200, $response->getStatusCode());

        preg_match_all('/<div id="(submitted-[a-z0-9-]+)" class="([^"]*)"/', (string) $response->getBody(), $messages, PREG_SET_ORDER);
        foreach ($messages as [, $id, $classes]) {
            $this->assertContains('is-hidden', explode(' ', $classes), "$page: #$id");
        }
    }

    /**
     * The sign-up's first step shown from the start, as its script (bulma-steps) makes it: the page drawn once
     */
    #[Test]
    public function signupFirstStepAtLoad(): void
    {
        $html = (string) self::guest()->get('/views/users/signup')->getBody();

        $this->assertSame(1, preg_match_all('/class="step-content[^"]*\bis-active\b[^"]*"/', $html), 'One step shown');
        $this->assertMatchesRegularExpression('/class="step-content[^"]*\bis-active\b[^"]*" content-step-id="0"/', $html, 'The first one');
    }

    /**
     * A guest's client: no cookie, the answers as they come
     */
    private static function guest(): Client
    {
        return new Client(['base_uri' => 'http://localhost/', 'http_errors' => false]);
    }

}
