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
     * The Scrum Master guide, linked under "How It Works"
     */
    #[Test]
    public function scrumMasterGuide(): void
    {
        $page = (string) self::guest()->get('/')->getBody();

        $this->assertStringContainsString('href="/views/guest/documentation/ScrumMaster-StepByStep">Scrum Master: Step by step</a>', $page);
    }

    /**
     * The FAQ: the home keeps the anonymity and the AI questions, short, the FAQ page has them all, in full
     */
    #[Test]
    public function faq(): void
    {
        $home = (string) self::guest()->get('/')->getBody();
        $this->assertStringContainsString('Are the votes really anonymous?', $home);
        $this->assertStringContainsString("Can an AI assistant read my teams' data?", $home);
        $this->assertStringContainsString('href="/views/guest/faq#faq-anonymous"', $home);
        $this->assertStringContainsString('href="/views/guest/faq#faq-ai-assistants"', $home);
        $this->assertStringContainsString('href="/views/guest/faq">More questions? Read the FAQ</a>', $home);
        foreach (['Is this a finalized product?', 'So, is it free?', 'Any missing features?', 'Who am I?'] as $question) {
            $this->assertStringNotContainsString($question, $home, 'On the FAQ page only: ' . $question);
        }
        $this->assertStringNotContainsString('One cookie is used to store the authentication token', $home, 'The cookies: on the FAQ page');

        $faq = (string) self::guest()->get('/views/guest/faq')->getBody();
        foreach (['faq-anonymous', 'faq-ai-assistants', 'faq-finalized', 'faq-free', 'faq-licence', 'faq-features', 'faq-author'] as $id) {
            $this->assertStringContainsString('<article class="accordion" id="' . $id . '">', $faq);
        }
        $this->assertStringContainsString('One cookie is used to store the authentication token', $faq);
        $this->assertStringContainsString('href="/views/guest/faq">FAQ</a>', $faq, 'In the footer');
    }

    /**
     * The logo (navbar): an SVG, the favicon's, a link to the home named for the screen readers, no image per theme anymore; the SVG favicon
     */
    #[Test]
    public function logo(): void
    {
        $page = (string) self::guest()->get('/views/guest/about')->getBody();

        $this->assertStringContainsString('<a class="navbar-item agile-logo-container" href="/" title="SmileAgile.io: Home" aria-label="SmileAgile.io: Home">', $page);
        $this->assertStringContainsString('<path d="M13 3L6 13H12L11 21L18 11H12L13 3Z"/>', $page, 'The spark, as the favicon');
        $this->assertStringContainsString('<link rel="icon" href="/images/favicon.svg" type="image/svg+xml" />', $page);
        $this->assertStringContainsString('<span class="brand-name" aria-hidden="true">Smile<span class="brand-accent">Agile</span></span>', $page);
        $this->assertStringNotContainsString('/images/smileagile_io-', $page);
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
