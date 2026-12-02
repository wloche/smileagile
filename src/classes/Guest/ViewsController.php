<?php
/**
 * Class ViewsController
 *
 * @package Guest
 */

declare(strict_types=1);

namespace Guest;

use Core\Env;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use SplFileInfo;
use Core\Exception\Env as EnvException;

/**
 * Class ViewsController
 *
 * @package Guest
 */
class ViewsController extends \Core\Controller\Views
{

    /** @var string Last update of the privacy policy and the terms and conditions: change it with their texts */
    public const string LEGAL_LAST_UPDATE = '2026-10-30';

    /** @var int security.txt's expiry, in days: RFC 9116 recommends less than a year, generated so it never goes stale */
    public const int SECURITY_TXT_DAYS = 180;

    /** @var string All the agent skills at once (scripts/source/skills-zip.sh), versioned by asset() */
    public const string SKILLS_ZIP = '/assets/skills/smileagile-skills.zip';

    /**
     * Show the home
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     */
    public function home(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'guest.home.html', [
            'page_title'     => '',
            'no_page_header' => true
        ]);

        return $response;
    }

    /**
     * Show the documentation
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     */
    public function documentation(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'guest.documentation.html', [
            'page_title' => _('Documentation')
        ]);

        return $response;
    }

    /**
     * Show the SM step by step doc
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     */
    public function smStepByStep(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'guest.sm-step-by-step.html', [
            'page_title' => _('Scrum Master: Step by step')
        ]);

        return $response;
    }

    /**
     * Show the MCP step by step doc: connect an AI assistant
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     */
    public function mcpStepByStep(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'guest.mcp-step-by-step.html', [
            'page_title' => _('AI assistants (MCP): Step by step'),
            'mcp_url'    => \Core\Request::baseUrl($request) . '/mcp',
            'base_url'   => \Core\Request::baseUrl($request),
        ]);

        return $response;
    }

    /**
     * The agent skills' guide, step by step: what they are, the download, installing them, using them
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function skillsStepByStep(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'guest.skills-step-by-step.html', [
            'page_title' => _('AI skills: Step by step'),
            'mcp_url'    => \Core\Request::baseUrl($request) . '/mcp',
            'skills_url' => \Core\Request::baseUrl($request) . '/skills.zip',
        ]);

        return $response;
    }

    /**
     * The REST API's reference: its OpenAPI description (/openapi.yaml, /openapi.json) in Swagger UI
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function apiReference(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'guest.api-reference.html', [
            'page_title' => _('API reference'),
            'base_url'   => \Core\Request::baseUrl($request),
        ]);

        return $response;
    }

    /**
     * All the agent skills at once: a stable address (the skills' README, a post), redirected to the current version's
     * zip, versioned as the CSS and the JS (long cached); the redirect itself isn't, a release changes it
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function skills(Request $request, Response $response, array $args): Response
    {
        return $response
            ->withHeader('Location', (new \Core\Twig\AssetExtension())->asset(self::SKILLS_ZIP))
            ->withHeader('Cache-Control', \Auth\CacheControl::NO_CACHE)
            ->withStatus(302);
    }

    /**
     * The sitemap for the search engines: the public pages, in English and French (Sitemap)
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     */
    public function sitemap(Request $request, Response $response, array $args): Response
    {
        $sitemap = new Sitemap(
            \Core\App::getInstance()->getRouteCollector()->getRoutes(),
            (string) file_get_contents(dirname(__DIR__, 3) . '/public/robots.txt'),
            \Core\Request::baseUrl($request)
        );
        $response->getBody()->write($sitemap->toXml());

        return $response->withHeader('Content-Type', 'application/xml; charset=utf-8');
    }

    /**
     * The site's index for the AI agents (https://llmstxt.org): the MCP server, the skills, the REST API's OpenAPI
     * description, the documentation; its links the address it's reached at, as the sitemap
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     */
    public function llmsTxt(Request $request, Response $response, array $args): Response
    {
        $response->getBody()->write((new LlmsTxt(\Core\Request::baseUrl($request)))->toMarkdown());

        return $response->withHeader('Content-Type', 'text/markdown; charset=utf-8');
    }

    /**
     * The documentation in full, for the AI agents (https://llmstxt.org): the guides in Markdown, one after the other
     * (Guides, the MCP server's resources); in English whatever the visitor's language, its addresses the one it's
     * reached at. The privacy policy and the terms linked only
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     */
    public function llmsFullTxt(Request $request, Response $response, array $args): Response
    {
        \Core\Locale::reset();
        $host = \Core\Request::baseUrl($request);
        $guides = new Guides($this->getModule('view'));

        $parts = [
            "# SmileAgile: the documentation in full\n\n> " . \Core\Product::SUMMARY . "\n\n"
            . "Its index: $host/llms.txt. The privacy policy: $host/views/guest/privacy; the terms of use: $host/views/guest/terms.\n",
        ];
        foreach (array_keys(Guides::PAGES) as $name) {
            $parts[] = $guides->markdown($name, $host);
        }
        $response->getBody()->write(implode("\n---\n\n", $parts));

        return $response->withHeader('Content-Type', 'text/markdown; charset=utf-8');
    }

    /**
     * The contacts for the vulnerability reports (RFC 9116): the security address, as the privacy policy, whose Security
     * section is the policy
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     */
    public function securityTxt(Request $request, Response $response, array $args): Response
    {
        $baseUrl = \Core\Request::baseUrl($request);
        //--- Midnight UTC: the same file all day long
        $expires = (new \DateTimeImmutable('today', new \DateTimeZone('UTC')))->modify('+' . self::SECURITY_TXT_DAYS . ' days');

        $response->getBody()->write(implode("\n", [
            'Contact: mailto:' . Env::getSecurityEmail() . '?subject=' . rawurlencode(self::securitySubject()),
            'Expires: ' . $expires->format('Y-m-d\TH:i:s\Z'),
            'Preferred-Languages: en, fr',
            'Canonical: ' . $baseUrl . '/.well-known/security.txt',
            'Policy: ' . $baseUrl . '/views/guest/privacy#security',
        ]) . "\n");

        return $response->withHeader('Content-Type', 'text/plain; charset=utf-8');
    }

    /**
     * @return string The subject of a vulnerability report (security.txt, the privacy policy)
     */
    public static function securitySubject(): string
    {
        return Env::getAdminEmailSubject() . ': security report';
    }

    /**
     * Show the FAQ: every question with its full answer (the home has the short ones)
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     */
    public function faq(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'guest.faq.html', [
            'page_title' => _('FAQ'),
        ]);

        return $response;
    }

    /**
     * Show the privacy policy: what SmileAgile does with the data, the cookies, the rights
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     */
    public function privacy(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'guest.privacy.html', [
            'page_title'       => _('Privacy policy'),
            'last_update'      => self::LEGAL_LAST_UPDATE,
            'security_email'   => Env::getSecurityEmail(),
            'security_subject' => self::securitySubject(),
        ]);

        return $response;
    }

    /**
     * Show the terms and conditions
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     */
    public function terms(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'guest.terms.html', [
            'page_title'  => _('Terms and conditions'),
            'last_update' => self::LEGAL_LAST_UPDATE,
        ]);

        return $response;
    }

    /**
     * Show the contact
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     */
    public function contact(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'guest.contact.html', [
            'page_title'     => _('Contact'),
            'no_page_header' => true, // Its own header
        ]);

        return $response;
    }

    /**
     * Show the pricing
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     */
    public function pricing(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'guest.pricing.html', [
            'page_title' => _('Pricing')
        ]);

        return $response;
    }

    /**
     * Show the about
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     */
    public function about(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'guest.about.html', [
            'page_title'     => _('About'),
            'no_page_header' => true, // Its own header
        ]);

        return $response;
    }

    /**
     * Show the Changelog (from the parsing)
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     *
     * @throws EnvException
     */
    public function changelog(Request $request, Response $response, array $args): Response
    {
        $file = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'CHANGELOG.md';
        $f = new SplFileInfo($file);
        $changelog = new Changelog($f);
        $changelog->parse();

        $this->getModule('view')->render($response, 'changelog.html', [
            'page_title' => _('Changelog'),
            'changelog'  => $changelog
        ]);

        return $response;
    }

}
