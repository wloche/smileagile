<?php
/**
 * Class ViewsController
 *
 * @package Guest
 */

declare(strict_types=1);

namespace Guest;

use Core\Env;
use Core\Settings;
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
    public const LEGAL_LAST_UPDATE = '2026-10-08';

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
     * Show the Work In Progress page
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     */
    public function wip(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'errors.wip.html', [
            'page_title' => _('Work In Progress')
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
            'page_title' => _('SM step by step')
        ]);

        return $response;
    }

    /**
     * Show the MCP step by step doc: connect an AI assistant (#927)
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
            'page_title' => _('AI assistants (MCP) step by step'),
            'mcp_url'    => \Core\Request::baseUrl($request) . '/mcp',
        ]);

        return $response;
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
            'page_title'  => _('Privacy policy'),
            'last_update' => self::LEGAL_LAST_UPDATE,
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
            'page_title'        =>_('Contact'),
            'contact_webmaster' => Settings::getInstance()->contact_webmaster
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
            'page_title' => _('About')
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
            'page_title'     => _('Changelog'),
            'no_page_header' => true,
            'changelog'      => $changelog
        ]);

        return $response;
    }

}
