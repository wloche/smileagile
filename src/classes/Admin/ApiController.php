<?php
/**
 * Class ApiController
 *
 * @package Admin
 */

declare(strict_types=1);

namespace Admin;

use Core\Exception\Runtime;
use \Core\Locale;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class ApiController
 *
 * @package Admin
 */
class ApiController extends \Core\Controller\Api
{

    /**
     * Get the localizations
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws \Core\Exception\Runtime
     */
    public function getLocales(Request $request, Response $response, array $args): Response
    {
        //--- Optional: null, the default locale
        $locale = \Core\Request::getQueryParam($request, 'locale');
        $installedLocales = Locale::getInstalled();

        $locales = Locale::parseHttpAcceptLanguage((string) $locale);
        $usedLocale = Locale::setLocale($locales);

        $translation = gettext("by");

        $json = json_encode([
            'installed_locales' => $installedLocales,
            'requested_locale'  => $locale,
            'used_locale'       => $usedLocale,
            'translation'       => $translation
        ], JSON_UNESCAPED_UNICODE);

        if (json_last_error()) {
            throw new Runtime(json_last_error_msg());
        }

        $response->getBody()->write((string) $json);
        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }


    /**
     * POST /api/admin/directory-reviewer/reset: the directory reviewer's copy of the demo back to the demo's, what the
     * reviewer added to it gone, the account kept (DirectoryReviewer); no input
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response The reviewer's state after the reset
     */
    public function resetDirectoryReviewer(Request $request, Response $response, array $args): Response
    {
        $directoryReviewer = new DirectoryReviewer($this->getModule('db'));
        $directoryReviewer->reset();
        $status = $directoryReviewer->status();
        $this->getModule('logger')->info("RESET directory review by user #{$request->getAttribute('loggedUserId')}: {$status['surveys']} surveys");

        $response->getBody()->write((string) json_encode($status));
        return $response->withHeader('Content-Type', 'application/json');
    }
}