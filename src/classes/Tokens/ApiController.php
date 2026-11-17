<?php
/**
 * Class ApiController
 *
 * @package Tokens
 */

declare(strict_types=1);

namespace Tokens;

use Core\Controller\Api;

use Core\Exception;
use Fig\Http\Message\StatusCodeInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class ApiController
 *
 * A team's public chart link (its token): read, created (one per team), revoked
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
        $resource = self::_team($request);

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
        $resource = self::_team($request);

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
                throw new Exception\Unprocessable("Token {$entity->getResource()}/{$entity->getResourceId()} already exists");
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
        $resource = self::_team($request);

        $mapper = new Mapper($this->getModule('db'));
        $mapper->deleteByResourceAndId(\Auth\Acl::RESOURCE_TEAMS, $resource->getId());
        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * The path's team, as loaded and checked by the ACL
     *
     * @param Request $request
     * @return \Teams\Entity
     *
     * @throws Exception\Runtime Not a team
     */
    private static function _team(Request $request): \Teams\Entity
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof \Teams\Entity) {
            throw new Exception\Runtime('\Teams\Entity expected, got ' . get_debug_type($resource));
        }

        return $resource;
    }

}
