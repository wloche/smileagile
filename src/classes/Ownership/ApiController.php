<?php
/**
 * Class ApiOrganizations
 *
 * @package Ownership
 */

namespace Ownership;

use Core\Exception\NotFound;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

use Auth\MultiProprietaryInterface;

use Core\Exception\NotImplemented;
use Core\Exception\Runtime;

/**
 * Class Controller
 *
 * @package Ownership
 */
class ApiController extends \Core\Controller\Api
{

    /**
     * Get all Ownership of a
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     * @throws NotFound
     * @throws NotImplemented
     * @throws Runtime
     * @throws \ReflectionException
     */
    public function getAll(Request $request, Response $response, array $args): Response
    {
        /** @var $resource \Core\DatabaseEntity|ResourceInterface */
        $resource = $request->getAttribute('resource');

        if (!$resource instanceof MultiProprietaryInterface) {
            throw new Runtime('\Auth\MultiProprietaryInterface expected, got ' . get_class($resource));
        }

        $id = (int) $args['resource_id'];
        if ($resource->getId() !== $id) {
            throw new NotFound('Organization does not exist');
        }

        $mapper = new Mapper($this->getModule('db'));
        $ownership = $mapper->getByResource($resource);

        $response->getBody()->write(json_encode($ownership->toArray()));
        return $response->withHeader('Content-Type', 'application/json');
    }


//    /**
//     * Update an organization
//     *
//     * @param Request $request
//     * @param Response $response
//     * @param array $args
//     * @return Response
//     *
//     * @throws Conflict
//     * @throws NotFound
//     * @throws Runtime
//     * @throws BadRequest
//     * @throws NotImplemented
//     */
//    public function update(Request $request, Response $response, array $args): Response
//    {
//        $resource = $request->getAttribute('resource');
//        if (!$resource instanceof Entity) {
//            throw new Runtime('\Organizations\Entity expected, got ' . get_class($resource));
//        }
//
//        $id = (int) $args['id'];
//        if ($resource->getId() !== $id) {
//            throw new NotFound('Organization does not exist');
//        }
//
//        /* @var $resource Entity */
//        $parsedBody   = \Core\Request::getParsedBody($request);
//        $organization = $resource->fromArray($parsedBody);
//        try {
//            $mapper = new Mapper($this->getModule('db'));
//            $newTeam = $mapper->update($organization);
//        } catch (\PDOException $e) {
//            if ($e->getCode() === '23000') {
//                $this->getModule('logger')->error($e->getMessage());
//                throw new Conflict('Organization already exist');
//            }
//
//            throw $e;
//        }
//
//        $response->getBody()->write($newTeam->toJson());
//
//        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
//    }

}