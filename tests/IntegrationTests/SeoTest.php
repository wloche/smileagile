<?php
/**
 * Class SeoTest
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
 * Class SeoTest
 *
 * The page for the search engines and the social platforms (layout.html's seo_*): its canonical address in its own
 * language, the addresses of all its languages, its title (the brand, what SmileAgile is), its structured data
 *
 * @package Tests\IntegrationTests
 */
class SeoTest extends IntegrationTest
{

    /** @var array<string, string> The site's description, a page's without its own (layout.html): the vote page's line */
    public const array DEFAULT_DESCRIPTION = [
        'en' => 'SmileAgile is a simple, anonymous tool for Scrum Masters: the team morale, sprint after sprint, and better retrospectives.',
        'fr' => "SmileAgile est un outil simple et anonyme pour les Scrum Masters : le moral de l'équipe, sprint après sprint, et de meilleures rétrospectives.",
    ];

    /** An account's steps, an unknown account's: the page drawn all the same, its first step */
    private const string ACCOUNT_WORKFLOW = '/views/users/account-workflow/00000000-0000-4000-8000-000000000000';

    /**
     * @return array
     */
    public static function pagesProvider(): array
    {
        return [
            'home'             => ['/', 'en'],
            'home in French'   => ['/', 'fr'],
            'documentation'    => ['/views/guest/documentation', 'en'],
            'terms in French'  => ['/views/guest/terms', 'fr'],
            'pricing'          => ['/views/guest/pricing', 'en'],
        ];
    }

    #[Test]
    #[DataProvider('pagesProvider')]
    public function tags(string $path, string $language): void
    {
        $html = (string) self::guest()->get($path . '?lang=' . $language)->getBody();
        $english = 'https://www.smileagile.io' . $path;
        $canonical = $english . ($language === 'fr' ? '?lang=fr' : '');

        //--- Its canonical address: its own, in its language (the French page isn't a copy of the English one)
        $this->assertStringContainsString('<link rel="canonical" href="' . $canonical . '" />', $html);
        $this->assertStringContainsString('<meta property="og:url" content="' . $canonical . '" />', $html);
        //--- Every language's address
        $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="' . $english . '" />', $html);
        $this->assertStringContainsString('<link rel="alternate" hreflang="fr" href="' . $english . '?lang=fr" />', $html);
        $this->assertStringContainsString('<link rel="alternate" hreflang="x-default" href="' . $english . '" />', $html);

        //--- Its title: the brand, long enough to say what it is; the same for the social platforms
        $this->assertMatchesRegularExpression('#<title>([^<]+)</title>#', $html);
        preg_match('#<title>([^<]+)</title>#', $html, $title);
        $this->assertStringContainsString('SmileAgile', $title[1]);
        $this->assertGreaterThanOrEqual(40, mb_strlen(html_entity_decode($title[1], ENT_QUOTES)), $title[1]);
        $this->assertStringContainsString('<meta property="og:title" content="' . $title[1] . '" />', $html);
        $this->assertStringContainsString('<meta property="og:site_name" content="SmileAgile" />', $html);

        //--- Its structured data: a web page, its address, title and language
        $graph = $this->structuredData($html);
        $page = $graph[0];
        $this->assertSame('WebPage', $page['@type']);
        $this->assertSame($canonical, $page['url']);
        $this->assertSame(html_entity_decode($title[1], ENT_QUOTES), $page['name']);
        $this->assertSame($language, $page['inLanguage']);
        $this->assertNotEmpty($page['description']);

        //--- The home: the site and the organization, its logo
        $types = array_column($graph, '@type');
        if ($path === '/') {
            $this->assertContains('WebSite', $types);
            $this->assertContains('Organization', $types);
            $this->assertStringEndsWith('/assets/images/favicon-v2-512.png', $graph[array_search('Organization', $types)]['logo']);
        } else {
            $this->assertNotContains('Organization', $types);
        }
    }

    /**
     * The home and the pages with their own sharing tags: a title of 50-60 characters, a description of 160 at most (the
     * validators' recommendations), in both languages
     */
    #[Test]
    public function lengths(): void
    {
        foreach (['/', '/views/guest/privacy', '/views/guest/terms', '/views/guest/faq', '/views/guest/documentation', '/views/guest/changelog', '/views/guest/pricing',
                  '/views/guest/about', '/views/guest/contact', '/views/guest/documentation/Skills-StepByStep',
                  '/views/guest/documentation/ScrumMaster-StepByStep', '/views/guest/documentation/MCP-StepByStep',
                  '/views/users/signup', self::ACCOUNT_WORKFLOW] as $path) {
            foreach (['en', 'fr'] as $language) {
                $html = (string) self::guest()->get($path . '?lang=' . $language)->getBody();
                preg_match('#<title>([^<]+)</title>#', $html, $title);
                preg_match('#<meta name="description" content="([^"]+)" />#', $html, $description);
                $title = html_entity_decode($title[1], ENT_QUOTES);
                $description = html_entity_decode($description[1], ENT_QUOTES);

                $this->assertGreaterThanOrEqual(50, mb_strlen($title), "$path, $language: $title");
                $this->assertLessThanOrEqual(60, mb_strlen($title), "$path, $language: $title");
                $this->assertLessThanOrEqual(160, mb_strlen($description), "$path, $language: $description");
                $this->assertNotSame(self::DEFAULT_DESCRIPTION[$language], $description, "$path, $language: its own description");
            }
        }
    }

    /**
     * An account's steps (the sign-up's and the email's link): its link's preview, its own image in its language; read by
     * the platforms (robots.txt allows it), never in the search engines (its noindex header)
     */
    #[Test]
    public function accountWorkflow(): void
    {
        foreach (['en', 'fr'] as $language) {
            $response = self::guest()->get(self::ACCOUNT_WORKFLOW . '?lang=' . $language);
            $html = (string) $response->getBody();

            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame('noindex', $response->getHeaderLine('X-Robots-Tag'));
            $this->assertStringContainsString('<meta property="og:image" content="https://www.smileagile.io/assets/images/og-SmileAgile-v5-account-' . $language . '.png" />', $html);
            $this->assertFileExists(dirname(__DIR__, 2) . '/public/assets/images/og-SmileAgile-v5-account-' . $language . '.png');
        }

        $robots = file_get_contents(dirname(__DIR__, 2) . '/public/robots.txt');
        $this->assertStringContainsString("\nAllow: /views/users/account-workflow\n", $robots);
    }

    /**
     * The sharing tags' language: the page's, English and French the alternates; a vote page's language (f.e. German)
     * elsewhere is English: the guest pages' texts are in English and French only
     */
    #[Test]
    public function locale(): void
    {
        $html = (string) self::guest()->get('/views/guest/faq?lang=fr')->getBody();
        $this->assertStringContainsString('<meta property="og:locale" content="fr_FR" />', $html);
        $this->assertStringContainsString('<meta property="og:locale:alternate" content="en_US" />', $html);
        $this->assertSame(1, substr_count($html, 'og:locale:alternate'));

        $html = (string) self::guest()->get('/views/guest/faq?lang=de')->getBody();
        $this->assertStringContainsString('<meta property="og:locale" content="en_US" />', $html);
        $this->assertStringContainsString('<meta property="og:locale:alternate" content="fr_FR" />', $html);
        $this->assertStringNotContainsString('de_DE', $html);
    }

    /**
     * A page without its own description: the site's, within the limits, the old one gone (with its keywords)
     */
    #[Test]
    public function defaultDescription(): void
    {
        foreach (['en', 'fr'] as $language) {
            $html = (string) self::guest()->get('/views/users/auth?lang=' . $language)->getBody();
            preg_match('#<meta name="description" content="([^"]+)" />#', $html, $description);

            $this->assertSame(self::DEFAULT_DESCRIPTION[$language], html_entity_decode($description[1] ?? '', ENT_QUOTES), $language);
            $this->assertLessThanOrEqual(160, mb_strlen(self::DEFAULT_DESCRIPTION[$language]));
            $this->assertStringNotContainsString('Employee Retention', $html, "$language: the old description, the old keywords");
        }
    }

    /**
     * The Changelog: its heading, an H1
     */
    #[Test]
    public function changelogHeading(): void
    {
        $html = (string) self::guest()->get('/views/guest/changelog')->getBody();

        $this->assertSame(1, substr_count($html, '<h1'));
    }

    /**
     * The FAQ: a FAQ page (its questions are added by guest.faq.js, from the page)
     */
    #[Test]
    public function faq(): void
    {
        $graph = $this->structuredData((string) self::guest()->get('/views/guest/faq')->getBody());

        $this->assertSame('FAQPage', $graph[0]['@type']);
    }

    /**
     * An error page: still rendered (no current_url() for the error handler), no canonical address
     */
    #[Test]
    public function errorPage(): void
    {
        $response = self::guest()->get('/views/does-not-exist');

        $this->assertSame(404, $response->getStatusCode());
        $this->assertStringNotContainsString('rel="canonical"', (string) $response->getBody());
    }

    /**
     * The structured data of a page: its graph
     *
     * @param string $html
     * @return array
     */
    private function structuredData(string $html): array
    {
        $this->assertMatchesRegularExpression('#<script type="application/ld\+json" id="structured-data">(.+?)</script>#s', $html);
        preg_match('#<script type="application/ld\+json" id="structured-data">(.+?)</script>#s', $html, $script);
        $data = json_decode($script[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('https://schema.org', $data['@context']);

        return $data['@graph'];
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
