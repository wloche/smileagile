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
use OpenApi\Spec as OAS;

/**
 * Class ApiController
 *
 * A team's or a department's public chart link (its token): read, created (one each), revoked. A department's is
 * published by an owner of all its teams only, and works while they are theirs ({@see \Organizations\ChartViewsController::drawByToken()})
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
    #[OAS\Operation\Get(
        path: '/api/teams/{id}/token',
        operationId: 'getChartLink',
        summary: "Get a team's public chart link",
        tags: ['Teams'],
        parameters: [new OAS\Parameter(name: 'id', description: "The team's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 200, description: 'Its chart link', content: new OAS\MediaType\Json(ref: '#/components/schemas/ChartLink')),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function getForTeam(Request $request, Response $response, array $args): Response
    {
        return $this->read($request, $response, self::team($request));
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
    #[OAS\Operation\Post(
        path: '/api/teams/{id}/token',
        operationId: 'createChartLink',
        summary: "Publish a team's chart link",
        description: 'Anyone with the link sees its morale chart, without signing in',
        tags: ['Teams'],
        parameters: [new OAS\Parameter(name: 'id', description: "The team's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 201, description: 'The chart link', content: new OAS\MediaType\Json(ref: '#/components/schemas/ChartLink')),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 422, description: 'Published already', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function createForTeam(Request $request, Response $response, array $args): Response
    {
        return $this->create($request, $response, self::team($request));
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
    #[OAS\Operation\Delete(
        path: '/api/teams/{id}/token',
        operationId: 'revokeChartLink',
        summary: "Revoke a team's chart link",
        tags: ['Teams'],
        parameters: [new OAS\Parameter(name: 'id', description: "The team's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 204, description: 'Revoked: the link no longer works'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function revokeForTeam(Request $request, Response $response, array $args): Response
    {
        return $this->revoke($response, self::team($request));
    }

    /**
     * Get the token for a department
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Exception\Env
     * @throws Exception\NotFound
     * @throws Exception\Range
     * @throws Exception\Runtime
     */
    #[OAS\Operation\Get(
        path: '/api/organizations/{id}/token',
        operationId: 'getOrganizationChartLink',
        summary: "Get a department's public chart link",
        tags: ['Organizations'],
        parameters: [new OAS\Parameter(name: 'id', description: "The department's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 200, description: 'Its chart link', content: new OAS\MediaType\Json(ref: '#/components/schemas/ChartLink')),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function getForOrganization(Request $request, Response $response, array $args): Response
    {
        return $this->read($request, $response, self::organization($request));
    }

    /**
     * Create a token for a department: by an owner of all its teams
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Exception\Env
     * @throws Exception\Forbidden
     * @throws Exception\Range
     * @throws Exception\Runtime
     * @throws Exception\Unprocessable
     */
    #[OAS\Operation\Post(
        path: '/api/organizations/{id}/token',
        operationId: 'createOrganizationChartLink',
        summary: "Publish a department's chart link",
        description: "Anyone with the link sees its morale chart, without signing in, as its owner does (the small numbers hidden; a team's votes known, the others' may be worked out by subtracting them). Only an owner of every team of the department publishes it; the link works while they are theirs (else 403)",
        tags: ['Organizations'],
        parameters: [new OAS\Parameter(name: 'id', description: "The department's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 201, description: 'The chart link', content: new OAS\MediaType\Json(ref: '#/components/schemas/ChartLink')),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, description: 'Not this department, or a team of it not yours', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 422, description: 'Published already', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function createForOrganization(Request $request, Response $response, array $args): Response
    {
        $organization = self::organization($request);

        $notOwned = (new \OrganizationsTeams\Mapper($this->getModule('db')))
            ->getTeamsNotOwnedBy($organization->getId(), (int) $request->getAttribute('loggedUserId'));
        if ($notOwned) {
            throw new Exception\Forbidden('Only an owner of every team of the department publishes its link; not yours: ' . implode(', ', $notOwned));
        }

        return $this->create($request, $response, $organization);
    }

    /**
     * Revoke the token for a department
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Exception\NotFound
     * @throws Exception\Runtime
     */
    #[OAS\Operation\Delete(
        path: '/api/organizations/{id}/token',
        operationId: 'revokeOrganizationChartLink',
        summary: "Revoke a department's chart link",
        tags: ['Organizations'],
        parameters: [new OAS\Parameter(name: 'id', description: "The department's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 204, description: 'Revoked: the link no longer works'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function revokeForOrganization(Request $request, Response $response, array $args): Response
    {
        return $this->revoke($response, self::organization($request));
    }

    /**
     * The link of a team or a department
     *
     * @param Request $request
     * @param Response $response
     * @param \Teams\Entity|\Organizations\Entity $resource
     * @return Response
     *
     * @throws Exception\Env
     * @throws Exception\NotFound
     * @throws Exception\Range
     * @throws Exception\Runtime
     */
    private function read(Request $request, Response $response, \Teams\Entity|\Organizations\Entity $resource): Response
    {
        $mapper = new Mapper($this->getModule('db'));
        $entity = $resource instanceof \Organizations\Entity
            ? $mapper->getByOrganization($resource->getId())
            : $mapper->getByTeam($resource->getId());
        $link = $entity->toLink(\Core\Request::baseUrl($request));
        if ($resource instanceof \Organizations\Entity) {
            //--- Refused while its publisher doesn't own every team (Organizations\ChartViewsController::drawByToken())
            $link['not_owned_teams'] = array_values((new \OrganizationsTeams\Mapper($this->getModule('db')))
                ->getTeamsNotOwnedBy($resource->getId(), (int) $entity->getUserId()));
        }
        $response->getBody()->write((string) json_encode($link));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(StatusCodeInterface::STATUS_OK);
    }

    /**
     * A new link for a team or a department, its publisher kept
     *
     * @param Request $request
     * @param Response $response
     * @param \Teams\Entity|\Organizations\Entity $resource
     * @return Response
     *
     * @throws Exception\Env
     * @throws Exception\Range
     * @throws Exception\Runtime
     * @throws Exception\Unprocessable Published already
     */
    private function create(Request $request, Response $response, \Teams\Entity|\Organizations\Entity $resource): Response
    {
        $jwt = new \Auth\Jwt($request);
        $jwt->withResource($resource);

        $entity = new Entity(
            [
                'resource'     => $resource->getResourceId(),
                'resource_id'  => $resource->getId(),
                'jwt'          => $jwt->get()->toString(),
                'user_id'      => $request->getAttribute('loggedUserId'),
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
     * The link of a team or a department revoked
     *
     * @param Response $response
     * @param \Teams\Entity|\Organizations\Entity $resource
     * @return Response
     *
     * @throws Exception\NotFound
     * @throws Exception\Runtime
     */
    private function revoke(Response $response, \Teams\Entity|\Organizations\Entity $resource): Response
    {
        (new Mapper($this->getModule('db')))->deleteByResourceAndId($resource->getResourceId(), $resource->getId());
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

    /**
     * The path's department, as loaded and checked by the ACL
     *
     * @param Request $request
     * @return \Organizations\Entity
     *
     * @throws Exception\Runtime Not a department
     */
    private static function organization(Request $request): \Organizations\Entity
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof \Organizations\Entity) {
            throw new Exception\Runtime('\Organizations\Entity expected, got ' . get_debug_type($resource));
        }

        return $resource;
    }

}
