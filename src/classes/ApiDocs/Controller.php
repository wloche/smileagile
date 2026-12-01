<?php
/**
 * Class Controller
 *
 * @package ApiDocs
 */

declare(strict_types=1);

namespace ApiDocs;

use Auth\CacheControl;
use Core\Env;
use Core\Exception\NotFound;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class Controller
 *
 * The dev stack's OpenAPI description, the full one (the server-only routes too), generated at each request:
 * `/openapi.yaml`, `/openapi.json`. Elsewhere, the public one, built at release (scripts/source/openapi.php), is a
 * static file served before reaching the app: this route answers 404
 *
 * @package ApiDocs
 */
class Controller extends \Core\Controller
{

    /**
     * The description, in YAML or JSON
     *
     * @param Request $request
     * @param Response $response
     * @param array{format: string} $args
     *
     * @return Response
     *
     * @throws NotFound Not the dev stack (its static file missing)
     */
    public function spec(Request $request, Response $response, array $args): Response
    {
        if (!Env::isDev() || !class_exists(\OpenApi\Generator::class)) {
            throw new NotFound('Not found');
        }

        //--- The address it's reached at (localhost:8080, a tunnel): an API client's import gets its base URL from it
        $openapi = Spec::build(true, \Core\Request::baseUrl($request));
        $yaml = $args['format'] === 'yaml';
        $response->getBody()->write($yaml ? $openapi->toYaml() : $openapi->toJson());

        return $response
            ->withHeader('Content-Type', $yaml ? 'application/yaml' : 'application/json')
            ->withHeader('Cache-Control', CacheControl::PRIVATE_NO_STORE);
    }

}
