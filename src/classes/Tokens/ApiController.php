<?php
/**
 * Class ApiController
 *
 * @package Tokens
 */

namespace Tokens;

use Core\Controller\Api;

use Core\Exception;
use Fig\Http\Message\StatusCodeInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;


/**
 * Class Controller
 *
 * @package Tokens
 */
class ApiController extends Api
{

    /**
     * Get a token for a team
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Exception\Env
     * @throws Exception\Range
     * @throws Exception\Runtime
     * @throws Exception\Unprocessable
     */
    public function getForTeam(Request $request, Response $response, array $args): Response
    {
        /** @var $resource \Teams\Entity */
        $resource = $request->getAttribute('resource');

        if (!$resource instanceof \Teams\Entity) {
            throw new Exception\Runtime('\Teams\Entities expected, got ' . get_class($resource));
        }

        $mapper = new Mapper($this->getModule('db'));
        $entity = $mapper->getByTeam($resource->getId());
        $response->getBody()->write($entity->toJson());
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(StatusCodeInterface::STATUS_OK);
    }

    /**
     * Create a token for a team
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Exception\Env
     * @throws Exception\Range
     * @throws Exception\Runtime
     * @throws Exception\Unprocessable
     */
    public function createForTeam(Request $request, Response $response, array $args): Response
    {
        /** @var $resource \Teams\Entity */
        $resource = $request->getAttribute('resource');

        if (!$resource instanceof \Teams\Entity) {
            throw new Exception\Runtime('\Teams\Entities expected, got ' . get_class($resource));
        }

        $jwt = new \Auth\Jwt($request);
        $jwt->withResource($resource);

        $entity = new Entity(
            [
                'resource'     => \Auth\Acl::RESOURCE_TEAMS,
                'resource_id'  => $resource->getId(),
                'jwt'          => $jwt->get()->toString()
            ]
        );

        try {
            $mapper = new Mapper($this->getModule('db'));
            $newEntity = $mapper->save($entity);
        } catch (\PDOException $e) {

            trigger_error($e->getMessage());

            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new Exception\Unprocessable("Token {$entity->getResource()}/{$entity->getTeamId()} already exists");
            }

            throw $e;
        }

        $response->getBody()->write($newEntity->toJson());
        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * Revoke the token for a team
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Exception\Env
     * @throws Exception\Range
     * @throws Exception\Runtime
     * @throws Exception\Unprocessable
     */
    public function revokeForTeam(Request $request, Response $response, array $args): Response
    {
        /** @var $resource \Teams\Entity */
        $resource = $request->getAttribute('resource');

        if (!$resource instanceof \Teams\Entity) {
            throw new Exception\Runtime('\Teams\Entities expected, got ' . get_class($resource));
        }

        $mapper = new Mapper($this->getModule('db'));
        $entity = $mapper->deleteByResourceAndId(\Auth\Acl::RESOURCE_TEAMS, $resource->getId());
        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

}
