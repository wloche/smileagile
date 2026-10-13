<?php
/**
 * Class HomeTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class HomeTest
 *
 * The home's calls to action: the sign up for a visitor, the teams for a signed in user, with their own labels.
 *
 * @package Tests\IntegrationTests
 */
class HomeTest extends IntegrationTest
{

    /** @var int A signed in user */
    protected $_userId = 1;

    /**
     * A visitor: start a survey, sign up first (the admin activates the account)
     */
    #[Test]
    public function visitor(): void
    {
        $page = (string) self::guest()->get('/')->getBody();

        $this->assertStringContainsString('href="/views/users/signup">Start a Team Survey (Free)</a>', $page);
        $this->assertStringContainsString('href="/views/users/signup">Create Your First Team Survey</a>', $page);
        $this->assertStringContainsString('An admin activates the new accounts', $page);
        $this->assertStringNotContainsString('Go to My Teams', $page);
    }

    /**
     * A signed in user: their teams, no sign up
     */
    #[Test]
    public function signedIn(): void
    {
        $page = (string) $this->getHttp()->get('/')->getBody();

        $this->assertStringContainsString('href="/views/teams">Go to My Teams</a>', $page);
        $this->assertStringContainsString('href="/views/teams">Launch Your Next Survey</a>', $page);
        $this->assertStringNotContainsString('Start a Team Survey (Free)', $page);
        $this->assertStringNotContainsString('Create Your First Team Survey', $page);
        $this->assertStringNotContainsString('An admin activates the new accounts', $page);
    }

    /**
     * The AI assistants: text badges under the hero (no logos), a sample conversation said to be an example
     */
    #[Test]
    public function aiAssistants(): void
    {
        $page = (string) self::guest()->get('/')->getBody();

        $this->assertStringContainsString('id="ai-badges"', $page);
        foreach (['Claude', 'ChatGPT', 'Cursor'] as $assistant) {
            $this->assertStringContainsString('<span class="tag is-ai is-light is-medium">' . $assistant . '</span>', $page);
        }
        $this->assertStringContainsString('href="/views/guest/documentation/MCP-StepByStep">and more: step by step</a>', $page);

        $this->assertStringContainsString('id="ai-example"', $page);
        $this->assertStringContainsString('Example: a fictional team', $page, 'The conversation is an example');
    }

    /**
     * A client without the user's cookies
     *
     * @return Client
     */
    private static function guest(): Client
    {
        return new Client(['base_uri' => 'http://localhost/', 'allow_redirects' => false, 'http_errors' => false]);
    }

}
