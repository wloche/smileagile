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
use OpenApi\Spec as OAS;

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
    #[OAS\Operation\Get(
        path: '/api/locales',
        operationId: 'getLocales',
        summary: "The server's languages",
        description: 'The installed locales, and the one a language picks',
        tags: ['Administration'],
        parameters: [new OAS\Parameter(name: 'locale', description: 'An `Accept-Language` value', in: 'query', schema: new OAS\Schema(type: 'string', example: 'fr-FR'))],
        responses: [
            new OAS\Response(response: 200, description: 'The locales', content: new OAS\MediaType\Json(properties: [
                new OAS\Property(property: 'installed_locales', schema: new OAS\Schema(type: 'array', items: new OAS\Schema\Items(type: 'string'))),
                new OAS\Property(property: 'requested_locale', schema: new OAS\Schema(type: ['string', 'null'])),
                new OAS\Property(property: 'used_locale', schema: new OAS\Schema(type: ['string', 'null'])),
                new OAS\Property(property: 'translation', schema: new OAS\Schema(type: 'string', description: 'A word translated, to check')),
            ])),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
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
    #[OAS\Operation\Post(
        path: '/api/admin/directory-reviewer/reset',
        operationId: 'resetDirectoryReviewer',
        summary: "Reset the directory reviewer's demo",
        description: "Its copy of the demo department back to the demo's, what the reviewer added gone, the account kept",
        tags: ['Administration'],
        responses: [
            new OAS\Response(response: 200, description: 'The reviewer and its copy', content: new OAS\MediaType\Json(properties: [
                new OAS\Property(property: 'user_id', schema: new OAS\Schema(type: ['integer', 'null'])),
                new OAS\Property(property: 'email', schema: new OAS\Schema(type: 'string')),
                new OAS\Property(property: 'connected_on', schema: new OAS\Schema(ref: '#/components/schemas/Timestamp')),
                new OAS\Property(property: 'last_mcp_use', schema: new OAS\Schema(ref: '#/components/schemas/Timestamp')),
                new OAS\Property(property: 'teams', schema: new OAS\Schema(type: 'integer')),
                new OAS\Property(property: 'surveys', schema: new OAS\Schema(type: 'integer')),
                new OAS\Property(property: 'added_surveys', schema: new OAS\Schema(type: 'integer')),
            ])),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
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