<?php
/**
 * Class HomeTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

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

    /** A signed in user */
    protected ?int $_userId = 1;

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
     * The hero's preview: the morale chart, a screenshot per theme, in the page's language (English by default)
     */
    #[Test]
    public function heroPreview(): void
    {
        foreach (['en' => 'en', 'fr' => 'fr', 'de' => 'en'] as $language => $images) {
            $page = (string) self::guest()->get('/?lang=' . $language)->getBody();

            foreach (['light', 'dark'] as $theme) {
                $image = "/assets/images/home/morale-chart-$images-$theme.webp";
                $this->assertStringContainsString('class="hero-preview-' . $theme . '" src="' . $image . '"', $page, $language);
                $this->assertFileExists(dirname(__DIR__, 2) . '/public' . $image);
            }
        }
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
     * The FAQ: the home keeps the anonymity and the AI questions, short, the FAQ page has them all, in full (no
     * accordion), by topic, its structured data rendered by the server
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
        $ids = ['faq-anonymous', 'faq-team-size', 'faq-ai-assistants', 'faq-scrum', 'faq-languages', 'faq-department', 'faq-data',
                'faq-finalized', 'faq-free', 'faq-licence', 'faq-features', 'faq-author'];
        foreach ($ids as $id) {
            $this->assertStringContainsString('<div class="faq-question" id="' . $id . '">', $faq);
        }
        foreach (['faq-group-privacy', 'faq-group-using', 'faq-group-project'] as $group) {
            $this->assertStringContainsString('href="#' . $group . '"', $faq, 'A link per topic');
        }
        //--- The cookies: one short answer, the details in the privacy policy
        $this->assertStringContainsString('href="/views/guest/privacy#cookies"', $faq);
        $this->assertStringNotContainsString('One cookie is used to store the authentication token', $faq);
        $this->assertStringContainsString('href="/views/guest/faq">FAQ</a>', $faq, 'In the footer');
        $this->assertStringNotContainsString('accordion', $faq, 'Every answer shown');

        //--- The structured data, by the server: every question, its answer as text
        preg_match('#<script type="application/ld\+json" id="structured-data">(.*?)</script>#s', $faq, $script);
        $page = current(array_filter(json_decode($script[1], true)['@graph'], fn ($item) => $item['@type'] === 'FAQPage'));
        $this->assertCount(count($ids), $page['mainEntity']);
        $this->assertSame('Are the votes really anonymous?', $page['mainEntity'][0]['name']);
        $this->assertStringStartsWith("Absolutely! It's actually a strong requirement", $page['mainEntity'][0]['acceptedAnswer']['text']);
        $this->assertStringNotContainsString('<', $page['mainEntity'][0]['acceptedAnswer']['text'], 'Text, no HTML');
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
        $this->assertStringContainsString('<link rel="icon" href="/assets/images/favicon-v2.svg" type="image/svg+xml" />', $page);
        $this->assertStringContainsString('<span class="brand-name" aria-hidden="true">Smile<span class="brand-accent">Agile</span></span>', $page);
        $this->assertStringNotContainsString('/assets/images/smileagile_io-', $page);
    }

    /**
     * The theme: the user's choice (the theme cookie), else the system's (set before the page is drawn, light without
     * JavaScript); an unknown value is no choice
     */
    #[Test]
    public function theme(): void
    {
        $system = (string) self::guest()->get('/')->getBody();
        $this->assertStringContainsString('data-theme="light" data-theme-system>', $system);
        $this->assertStringContainsString('<meta name="color-scheme" content="light dark" />', $system, "The browser's colors: the system's");
        $this->assertStringContainsString("window.matchMedia('(prefers-color-scheme: dark)')", $system, 'The system theme, before the page is drawn');

        foreach (['dark', 'light'] as $theme) {
            $chosen = (string) self::guest()->get('/', ['headers' => ['Cookie' => 'theme=' . $theme]])->getBody();
            $this->assertStringContainsString('data-theme="' . $theme . '">', $chosen);
            $this->assertStringContainsString('<meta name="color-scheme" content="' . $theme . '" />', $chosen, "The browser's colors: the theme's");
            $this->assertStringNotContainsString('data-theme-system', $chosen);
            $this->assertStringNotContainsString("window.matchMedia('(prefers-color-scheme: dark)')", $chosen);
        }

        $unknown = (string) self::guest()->get('/', ['headers' => ['Cookie' => 'theme=blue']])->getBody();
        $this->assertStringContainsString('data-theme="light" data-theme-system>', $unknown);
    }

    /**
     * The fonts: Inter and Font Awesome self-hosted, preloaded (drawn with the page, no late text or icon), no CDN script
     */
    #[Test]
    public function fonts(): void
    {
        $page = (string) self::guest()->get('/')->getBody();

        $this->assertStringContainsString('<link rel="preload" href="/assets/css/fonts/inter/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin />', $page);
        $this->assertStringContainsString('<link rel="preload" href="/assets/css/fonts/fontawesome/fa-solid-900.woff2" as="font" type="font/woff2" crossorigin />', $page);
        $this->assertStringNotContainsString('use.fontawesome.com', $page, 'No icon swapped in by a script');

        foreach (['inter/inter-latin-wght-normal.woff2', 'fontawesome/fa-solid-900.woff2', 'fontawesome/fa-regular-400.woff2', 'fontawesome/fa-brands-400.woff2'] as $font) {
            $this->assertFileExists(dirname(__DIR__, 2) . '/public/assets/css/fonts/' . $font);
        }
    }

    /**
     * "Report an issue": an email to the support, prefilled (footer, FAQ); no placeholder page anymore
     */
    #[Test]
    public function reportAnIssue(): void
    {
        $mailto = 'href="mailto:' . \Core\Env::getSupportEmail() . '?subject=' . rawurlencode('[SmileAgile Bug] Issue Report') . '&amp;body=';
        foreach (['/', '/views/guest/faq'] as $page) {
            $this->assertStringContainsString($mailto, (string) self::guest()->get($page)->getBody(), $page);
        }
        $this->assertStringContainsString(rawurlencode("--- ISSUE DETAILS ---\n* What happened: \n"), (string) self::guest()->get('/')->getBody(), 'The body, line by line');

        $this->assertSame(404, self::guest()->get('/views/guest/bugs')->getStatusCode());
    }

    /**
     * "Contact me": an email for the feedback and the ideas, prefilled (the footer's "by Webmaster", the contact page)
     */
    #[Test]
    public function contactMe(): void
    {
        $mailto = 'href="mailto:' . \Core\Env::getFeedbackEmail() . '?subject=' . rawurlencode('[SmileAgile Feedback] General Inquiry & Ideas') . '&amp;body=';
        foreach (['/', '/views/guest/contact'] as $page) {
            $this->assertStringContainsString($mailto, (string) self::guest()->get($page)->getBody(), $page);
        }
        $this->assertStringContainsString(rawurlencode("--- YOUR FEEDBACK ---\n* What I love about the product so far: \n"), (string) self::guest()->get('/')->getBody(), 'The body, line by line');
    }

    /**
     * The sharing tags of the pages with their own image: in the page's language, the image drawn, a description
     */
    #[Test]
    public function pagesShareTheirOwnImage(): void
    {
        foreach (['privacy', 'terms', 'faq', 'documentation'] as $page) {
            foreach (['en', 'fr'] as $language) {
                $html = (string) self::guest()->get("/views/guest/$page?lang=$language")->getBody();
                $image = "/assets/images/og-SmileAgile-v5-$page-$language.png";

                $this->assertStringContainsString('<meta property="og:image" content="https://www.smileagile.io' . $image . '" />', $html, "$page, $language");
                $this->assertFileExists(dirname(__DIR__, 2) . '/public' . $image);
                $this->assertMatchesRegularExpression('#<meta property="og:description" content="([^"]{20,})" />#', $html, "$page, $language");
                preg_match('#<meta property="og:description" content="([^"]+)" />#', $html, $description);
                $this->assertStringContainsString('<meta name="description" content="' . $description[1] . '" />', $html, "$page, $language: the same summary for the search engines");
            }
        }
        $this->assertStringContainsString('content="Des votes anonymes, aucun cookie publicitaire', (string) self::guest()->get('/views/guest/privacy?lang=fr')->getBody(), 'Translated');
    }

    /**
     * About: the product's story and its author, their anchors kept (f.e. the FAQ's "Who am I?" links #about-author),
     * the author's links, in both languages
     */
    #[Test]
    public function about(): void
    {
        foreach (['en' => 'Why This Product Exists', 'fr' => 'Pourquoi ce produit existe'] as $language => $heading) {
            $page = (string) self::guest()->get('/views/guest/about?lang=' . $language)->getBody();

            $this->assertStringContainsString('id="about-product"', $page, $language);
            $this->assertStringContainsString('id="about-author"', $page, $language);
            $this->assertStringContainsString($heading, $page, $language);
            $this->assertStringContainsString('href="https://www.linkedin.com/in/loche/"', $page, $language);
            $this->assertStringContainsString('href="mailto:' . \Core\Env::getFeedbackEmail() . '?subject=', $page, $language);
            $this->assertStringContainsString('<strong>BMW Technology Corporation</strong>', $page, $language);
            $this->assertStringContainsString('href="https://www.strava.com/athletes/wloche"', $page, $language);
            $this->assertStringContainsString('class="about-timeline', $page, $language);
        }
        $this->assertStringContainsString('href="/views/guest/about#about-author"', (string) self::guest()->get('/views/guest/faq')->getBody(), 'The FAQ links the author');
    }

    /**
     * Contact: the feedback and the bug reports, each its prefilled email; LinkedIn; no X/Twitter (no third-party
     * script), in both languages
     */
    #[Test]
    public function contact(): void
    {
        foreach (['en' => 'Product Feedback & Ideas', 'fr' => 'Retours produit et idées'] as $language => $feedback) {
            $page = (string) self::guest()->get('/views/guest/contact?lang=' . $language)->getBody();

            $this->assertStringContainsString($feedback, $page, $language);
            $this->assertStringContainsString('id="feedback"', $page, $language);
            $this->assertStringContainsString('id="report-an-issue"', $page, $language);
            $this->assertMatchesRegularExpression('#<a href="mailto:' . preg_quote(\Core\Env::getFeedbackEmail(), '#') . '\?subject=[^"]+" class="button is-primary#', $page, $language);
            $this->assertMatchesRegularExpression('#<a href="mailto:' . preg_quote(\Core\Env::getSupportEmail(), '#') . '\?subject=[^"]+" class="button is-danger#', $page, $language);
            $this->assertStringContainsString('href="https://www.linkedin.com/in/loche/"', $page, $language);
            $this->assertStringNotContainsString('platform.twitter.com', $page, $language);
            $this->assertStringNotContainsString('twitter-timeline', $page, $language);
        }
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
