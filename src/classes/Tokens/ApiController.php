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
use OpenApi\Attributes as OA;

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
    #[OA\Get(
        path: '/api/teams/{id}/token',
        operationId: 'getChartLink',
        summary: "Get a team's public chart link",
        tags: ['Teams'],
        parameters: [new OA\Parameter(name: 'id', description: "The team's ID", in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Its chart link', content: new OA\JsonContent(ref: '#/components/schemas/ChartLink')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function getForTeam(Request $request, Response $response, array $args): Response
    {
        $resource = self::team($request);

        $mapper = new Mapper($this->getModule('db'));
        $entity = $mapper->getByTeam($resource->getId());
        $response->getBody()->write((string) json_encode($entity->toLink(\Core\Request::baseUrl($request))));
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
    #[OA\Post(
        path: '/api/teams/{id}/token',
        operationId: 'createChartLink',
        summary: "Publish a team's chart link",
        description: 'Anyone with the link sees its morale chart, without signing in',
        tags: ['Teams'],
        parameters: [new OA\Parameter(name: 'id', description: "The team's ID", in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 201, description: 'The chart link', content: new OA\JsonContent(ref: '#/components/schemas/ChartLink')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, description: 'Published already', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function createForTeam(Request $request, Response $response, array $args): Response
    {
        $resource = self::team($request);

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

        $response->getBody()->write((string) json_encode($newEntity->toLink(\Core\Request::baseUrl($request))));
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
    #[OA\Delete(
        path: '/api/teams/{id}/token',
        operationId: 'revokeChartLink',
        summary: "Revoke a team's chart link",
        tags: ['Teams'],
        parameters: [new OA\Parameter(name: 'id', description: "The team's ID", in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 204, description: 'Revoked: the link no longer works'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function revokeForTeam(Request $request, Response $response, array $args): Response
    {
        $resource = self::team($request);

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
    private static function team(Request $request): \Teams\Entity
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof \Teams\Entity) {
            throw new Exception\Runtime('\Teams\Entity expected, got ' . get_debug_type($resource));
        }

        return $resource;
    }

}
