<?php
/**
 * Class ApiController
 *
 * @package Ownership
 */

declare(strict_types=1);

namespace Ownership;

use Auth\MultiProprietaryInterface;
use Core\Controller\Api;
use Core\DatabaseEntity;
use Core\Exception\BadRequest;
use Core\Exception\Conflict;
use Core\Exception\Forbidden;
use Core\Exception\NotFound;
use Core\Exception\NotImplemented;
use Core\Exception\Range;
use Core\Exception\Runtime;
use Core\Patch;
use Fig\Http\Message\StatusCodeInterface;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use PDOException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use OpenApi\Spec as OAS;

/**
 * Class ApiController
 *
 * The owners of a resource (a team: /api/teams/{resource_id}/ownership): the ACL checks the user's rights on the
 * resource of the path; an ownership reached by its ID must be one of that resource's
 *
 * @package Ownership
 */
class ApiController extends Api
{

    /**
     * Get all Ownership of a @link ResourceInterface
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     *
     * @throws NotFound
     * @throws NotImplemented
     * @throws Runtime
     * @throws Range
     */
    #[OAS\Operation\Get(
        path: '/api/teams/{resource_id}/ownership',
        operationId: 'listTeamOwners',
        summary: "List a team's owners",
        tags: ['Ownership'],
        parameters: [new OAS\Parameter(name: 'resource_id', description: "The team's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 200, description: 'Its owners', content: new OAS\MediaType\Json(type: 'array', items: new OAS\Schema\Items(ref: '#/components/schemas/Ownership'))),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function getAll(Request $request, Response $response, array $args): Response
    {
        $resource = $this->resource($request, $args);

        $mapper = new Mapper($this->getModule('db'));
        $ownership = $mapper->getByResource($resource);

        $response->getBody()->write(json_encode($ownership->toArray()));
        return $response->withHeader('Content-Type', 'application/json');
    }


    /**
     * Get one Ownership of a @link ResourceInterface
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws NotFound Not the resource's
     * @throws Range
     * @throws Runtime
     */
    #[OAS\Operation\Get(
        path: '/api/teams/{resource_id}/ownership/{ownership_id}',
        operationId: 'getTeamOwner',
        summary: "Get one of a team's owners",
        tags: ['Ownership'],
        parameters: [new OAS\Parameter(name: 'resource_id', description: "The team's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer')), new OAS\Parameter(name: 'ownership_id', in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 200, description: 'The ownership', content: new OAS\MediaType\Json(ref: '#/components/schemas/Ownership')),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function getOne(Request $request, Response $response, array $args): Response
    {
        $resource = $this->resource($request, $args);
        $ownership = $this->ownership($resource, $args);

        $response->getBody()->write(json_encode($ownership->toArray()));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Create an Ownership on a @link ResourceInterface
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict Another resource than the path's
     * @throws Forbidden Another user's, by a user who neither owns the resource nor administers the teams
     * @throws Runtime
     * @throws BadRequest
     * @throws Range
     * @throws NotFound
     */
    #[OAS\Operation\Post(
        path: '/api/teams/{resource_id}/ownership',
        operationId: 'addTeamOwner',
        summary: 'Add an owner to a team',
        description: 'Yours (`"user_id": "current"`), or another user\'s when you own the team',
        tags: ['Ownership'],
        parameters: [new OAS\Parameter(name: 'resource_id', description: "The team's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(
            required: ['user_id', 'resource', 'team_id'],
            properties: [
                new OAS\Property(property: 'user_id', schema: new OAS\Schema(oneOf: [new OAS\Schema(type: 'integer'), new OAS\Schema(type: 'string', enum: ['current'])])),
                new OAS\Property(property: 'resource', schema: new OAS\Schema(type: 'string', enum: ['teams'])),
                new OAS\Property(property: 'team_id', schema: new OAS\Schema(type: 'integer', description: "The path's")),
            ],
        )),
        responses: [
            new OAS\Response(response: 201, description: 'The ownership created', content: new OAS\MediaType\Json(ref: '#/components/schemas/Ownership')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 409, description: "An owner already, an unknown user, or not the path's team", content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
        ],
    )]
    public function create(Request $request, Response $response, array $args): Response
    {
        $resource = $this->resource($request, $args);

        $parsedBody = \Core\Request::getParsedBody($request);
        if (!is_array($parsedBody)) {
            throw new Range('An ownership is expected');
        }

        if (($parsedBody['user_id'] ?? null) === 'current') {
            $parsedBody['user_id'] = (int) $request->getAttribute('loggedUserId');
        }

        $ownership = $this->checked(new Entity($parsedBody), $resource);

        //--- A teammate the team is shared with (not an owner) adds only themselves; its owners and TEAMS.ADMIN, anyone
        $loggedUserId = (int) $request->getAttribute('loggedUserId');
        if ($ownership->getUserId() !== $loggedUserId && !$this->managesOwners($resource, $loggedUserId)) {
            throw new Forbidden('Only your own ownership: you are not an owner of this resource');
        }

        try {
            $mapper = new Mapper($this->getModule('db'));
            $newOwnership = $mapper->save($ownership);
        } catch (PDOException $e) {
            trigger_error('Cannot create ownership: ' . $e->getMessage(), E_USER_WARNING);
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new Conflict('Ownership already exist or the user does not exist');
            }
            throw $e;
        }

        $response->getBody()->write($newOwnership->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * Delete an ownership of the resource
     *
     * @param Request $request
     * @param Response $response
     *
     * @param array $args
     *
     * @return Response
     *
     * @throws NotFound Not the resource's
     * @throws Runtime
     * @throws Range
     */
    #[OAS\Operation\Delete(
        path: '/api/teams/{resource_id}/ownership/{ownership_id}',
        operationId: 'removeTeamOwner',
        summary: 'Remove an owner from a team',
        tags: ['Ownership'],
        parameters: [new OAS\Parameter(name: 'resource_id', description: "The team's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer')), new OAS\Parameter(name: 'ownership_id', in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 204, description: 'Removed'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function delete(Request $request, Response $response, array $args): Response
    {
        $resource = $this->resource($request, $args);
        $ownership = $this->ownership($resource, $args);

        $mapper = new Mapper($this->getModule('db'));
        $mapper->deleteById((int) $ownership->getOwnershipId());

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * Update ALL ownership the given resource: each one of the path's resource, checked before any change
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     * @throws BadRequest
     * @throws Conflict An ownership of another resource than the path's
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     * @throws NotImplemented
     */
    #[OAS\Operation\Put(
        path: '/api/teams/{resource_id}/ownership',
        operationId: 'setTeamOwners',
        summary: "Replace a team's owners",
        description: 'All of them, each checked before any change',
        tags: ['Ownership'],
        parameters: [new OAS\Parameter(name: 'resource_id', description: "The team's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(type: 'array', items: new OAS\Schema\Items(ref: '#/components/schemas/Ownership'))),
        responses: [
            new OAS\Response(response: 200, description: 'Its owners', content: new OAS\MediaType\Json(type: 'array', items: new OAS\Schema\Items(ref: '#/components/schemas/Ownership'))),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 409, ref: '#/components/responses/Conflict'),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
        ],
    )]
    public function update(Request $request, Response $response, array $args): Response
    {
        $resource = $this->resource($request, $args);

        $parsedBody = \Core\Request::getParsedBody($request);
        if (!is_array($parsedBody)) {
            throw new Range("List of ownership is expected");
        }

        //--- Sanity checks on ownership entity
        $entities = new Entities();
        foreach ($parsedBody as $entity) {
            if (!is_array($entity)) {
                throw new Range("List of ownership is expected");
            }
            $entities->addEntity($this->checked(new Entity($entity), $resource));
        }

        //--- Update the Database
        $mapper = new Mapper($this->getModule('db'));
        //- Delete all ownership
        $mapper->deleteByResource($resource);
        //- Add all ownership
        foreach ($entities as $entity) {
            $mapper->save($entity);
        }

        //--- Return the new list of ownership
        $ownership = $mapper->getByResource($resource);
        $response->getBody()->write(json_encode($ownership->toArray()));

        return $response->withStatus(200);
    }

    /**
     * Patch: the logged user's own ownership (its favorite flag)
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws BadRequest
     * @throws NotFound Not the resource's
     * @throws NotImplemented
     * @throws Range
     * @throws Runtime
     * @throws Forbidden Another user's
     */
    #[OAS\Operation\Patch(
        path: '/api/teams/{resource_id}/ownership/{ownership_id}',
        operationId: 'updateTeamOwner',
        summary: 'Mark a team as your favorite, or not',
        description: 'Your own ownership only: JSON Patch, `replace` on `/is_favorite`',
        tags: ['Ownership'],
        parameters: [new OAS\Parameter(name: 'resource_id', description: "The team's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer')), new OAS\Parameter(name: 'ownership_id', in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(
            type: 'array',
            items: new OAS\Schema\Items(ref: '#/components/schemas/Patch'),
            example: [['op' => 'replace', 'path' => '/is_favorite', 'value' => true]],
        )),
        responses: [
            new OAS\Response(response: 200, description: 'The ownership updated', content: new OAS\MediaType\Json(ref: '#/components/schemas/Ownership')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 501, ref: '#/components/responses/NotImplemented'),
        ],
    )]
    public function patch(Request $request, Response $response, array $args): Response
    {
        $resource = $this->resource($request, $args);
        $entity = $this->ownership($resource, $args);

        $parsedBody = \Core\Request::getParsedBody($request);

        if ($entity->getUserId() !== (int) $request->getAttribute('loggedUserId')) {
            throw new Forbidden('Ownership does not belong to logged user');
        }

        /** @var Patch $patch */
        foreach ($parsedBody as $patch) {
            if ($patch->getOp() !== Patch::OP_REPLACE) {
                throw new NotImplemented('Operation ' . $patch->getOp() . ' is not supported');
            }

            try {
                $entity->set((string) $patch->getPath(), $patch->getValue());
            } catch (NotImplemented $e) {
                throw new NotImplemented('Path ' . $patch->getPath() . ' is not supported');
            }
        }

        $mapper = new Mapper($this->getModule('db'));
        $mapper->update($entity);
        $response->getBody()->write($entity->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_OK);
    }

    /**
     * The path's resource, as loaded and checked by the ACL: an owned one, its ID the path's
     *
     * @param Request $request
     * @param array $args
     *
     * @return DatabaseEntity&MultiProprietaryInterface&ResourceInterface
     *
     * @throws Runtime Not an owned resource
     * @throws NotFound Another one than the path's
     */
    private function resource(Request $request, array $args): DatabaseEntity&MultiProprietaryInterface&ResourceInterface
    {
        $resource = $request->getAttribute('resource');
        if (
            !$resource instanceof MultiProprietaryInterface
            || !$resource instanceof DatabaseEntity
            || !$resource instanceof ResourceInterface
        ) {
            throw new Runtime('\Auth\MultiProprietaryInterface expected, got ' . get_debug_type($resource));
        }

        if ($resource->getId() !== (int) $args['resource_id']) {
            throw new NotFound('Resource does not exist');
        }

        return $resource;
    }

    /**
     * An ownership of the path, the resource's only: the ACL checked the user's rights on the resource, not on the
     * ownership's ID
     *
     * @param DatabaseEntity&ResourceInterface $resource
     * @param array $args
     *
     * @return Entity
     *
     * @throws NotFound Not the resource's
     * @throws Range Not an ID
     * @throws Runtime
     */
    private function ownership(DatabaseEntity&ResourceInterface $resource, array $args): Entity
    {
        $ownership = (new Mapper($this->getModule('db')))->getById((int) $args['ownership_id']);
        if (
            $ownership->getResource() !== $resource->getResourceId()
            || $ownership->getResourceId() !== $resource->getId()
        ) {
            throw new NotFound('Ownership does not exist');
        }

        return $ownership;
    }

    /**
     * Can the user add or remove the resource's owners: one of its owners, or a TEAMS.ADMIN
     *
     * @param DatabaseEntity&MultiProprietaryInterface&ResourceInterface $resource
     * @param int $userId
     *
     * @return bool
     *
     * @throws Range
     */
    private function managesOwners(DatabaseEntity&MultiProprietaryInterface&ResourceInterface $resource, int $userId): bool
    {
        if (in_array($userId, $resource->getOwners()->getUserIds($resource->getResourceId()), true)) {
            return true;
        }

        return (new \Roles\Mapper($this->getModule('db')))->getByUserId($userId)->has(\Auth\Acl::ROLE_TEAMS_ADMIN);
    }

    /**
     * A new ownership, of the path's resource only
     *
     * @param Entity $ownership
     * @param DatabaseEntity&ResourceInterface $resource
     *
     * @return Entity
     *
     * @throws Conflict Another resource
     * @throws Runtime
     */
    private function checked(Entity $ownership, DatabaseEntity&ResourceInterface $resource): Entity
    {
        if ($ownership->getResource() !== $resource->getResourceId()) {
            throw new Conflict("Inconsistent resource between the resource and the payload");
        }
        if ($ownership->getResourceId() !== $resource->getId()) {
            throw new Conflict("Inconsistent id between the resource and the payload");
        }

        return $ownership;
    }

}
