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
            'page_title'     => Env::getName(),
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
            'page_title'     => sprintf(_('%s: Work In Progress'), Env::getName())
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
            'page_title'     => sprintf(_('%s: Documentation'), Env::getName())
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
            'page_title' => sprintf(_('%s: SM step by step'), Env::getName())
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
            'page_title'        => sprintf(_('%s: Contact'), Env::getName()),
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
            'page_title'    => _('Pricing')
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
            'page_title'    => _('About')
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
        if (!$f->isFile() || !$f->isReadable()) {
            $error = sprintf(_('The file "%s" is missing, hence cannot be parsed.'), $f->getFilename());
            throw new EnvException($error);
        }

        $parsedown = new \Parsedown();
        $changelog = $parsedown->text(file_get_contents($file));

        $this->getModule('view')->render($response, 'changelog.html', [
            'page_title' => _('Changelog'),
            'no_page_header' => true,
            'changelog'  => $changelog
        ]);

        return $response;
    }



}
