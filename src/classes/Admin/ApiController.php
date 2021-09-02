<?php
/**
 * Class ApiController
 *
 * @package Admin
 */

namespace Admin;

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
        $locale = \Core\Request::getQueryParam($request, 'locale');
        $installedLocales = Locale::getInstalled();

        $locales = Locale::parseHttpAcceptLanguage($locale);
        $usedLocale = Locale::setLocale($locales);

        $translation = gettext("by");

        $json = json_encode([
            'installed_locales' => $installedLocales,
            'requested_locale'  => $locale,
            'used_locale'       => $usedLocale,
            'translation'       => $translation
        ], JSON_UNESCAPED_UNICODE);

        if (json_last_error()) {
            $json = json_encode([
                'error' => json_last_error_msg()
            ]);
        }
        $response->getBody()->write($json);

        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }

}