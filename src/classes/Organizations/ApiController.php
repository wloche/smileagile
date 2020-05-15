<?php
/**
 * Class ApiOrganizations
 *
 * @package Organizations
 */

namespace Organizations;

use Core\Env;
use Core\Image;
use Core\Exception\NotFound;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

use Core\Exception\BadRequest;
use Core\Exception\NotImplemented;
use Core\Exception\Conflict;
use Core\Exception\Forbidden;
use Core\Exception\Runtime;
use Core\Exception\Range;

use Psr\Http\Message\UploadedFileInterface;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Class Controller
 *
 * @package Teams
 */
class ApiController extends \Core\Controller\Api
{

    /**
     * Update a team
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     *
     * @throws Conflict
     * @throws NotFound
     * @throws Runtime
     * @throws BadRequest
     * @throws NotImplemented
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Organizations\Entity expected, got ' . get_class($resource));
        }

        $id = (int) $args['id'];
        if ($resource->getId() !== $id) {
            throw new NotFound('Organization does not exist');
        }

        /* @var $resource Entity */
        $parsedBody   = \Core\Request::getParsedBody($request);
        $organization = $resource->fromArray($parsedBody);
        try {
            $mapper = new Mapper($this->getModule('db'));
            $newTeam = $mapper->update($organization);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new Conflict('Organization already exist');
            }

            throw $e;
        }

        $response->getBody()->write($newTeam->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }

}