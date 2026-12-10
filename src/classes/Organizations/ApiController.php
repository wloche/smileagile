<?php
/**
 * Class ApiController
 *
 * @package Organizations
 */

declare(strict_types=1);

namespace Organizations;

use Fig\Http\Message\StatusCodeInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

use Core\Exception\Forbidden;
use Core\Exception\NotFound;
use Core\Exception\Range;
use Core\Exception\BadRequest;
use Core\Exception\NotImplemented;
use Core\Exception\Conflict;
use Core\Exception\Runtime;
use OpenApi\Spec as OAS;

/**
 * Class ApiController
 *
 * The organizations (the departments) and their teams: an organization's teams are its owner's (or attached already),
 * never another user's, whatever the request asks
 *
 * @package Organizations
 */
class ApiController extends \Core\Controller\Api
{

    /**
     * Get all Organizations
     *
     * @param Request $request
     * @param Response $response
     *
     * @return Response
     * @throws Range
     */
    #[OAS\Operation\Get(
        path: '/api/organizations',
        operationId: 'listDepartments',
        summary: 'List your departments',
        tags: ['Departments'],
        responses: [
            new OAS\Response(response: 200, description: 'Your departments', content: new OAS\MediaType\Json(type: 'array', items: new OAS\Schema\Items(ref: '#/components/schemas/Department'))),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ],
    )]
    public function getAll(Request $request, Response $response): Response
    {
        /** @var Entities $resource */
        $resource = $request->getAttribute('resource');

        $response->getBody()->write($resource->toJson());
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Get one Organization
     *
     * @param Request $request
     * @param Response $response
     *
     * @return Response
     */
    #[OAS\Operation\Get(
        path: '/api/organizations/{id}',
        operationId: 'getDepartment',
        summary: 'Get a department',
        tags: ['Departments'],
        parameters: [new OAS\Parameter(name: 'id', description: "The department's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 200, description: 'The department', content: new OAS\MediaType\Json(ref: '#/components/schemas/Department')),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function getOne(Request $request, Response $response): Response
    {
        /** @var Entity $resource */
        $resource = $request->getAttribute('resource');

        $response->getBody()->write($resource->toJson());
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Create an Organization, with its teams: the user's own only
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict
     * @throws Runtime
     * @throws BadRequest
     * @throws Range
     * @throws Forbidden A team not the user's
     * @throws NotImplemented
     */
    #[OAS\Operation\Post(
        path: '/api/organizations',
        operationId: 'createDepartment',
        summary: 'Create a department',
        description: 'With your teams; you become its owner',
        tags: ['Departments'],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(ref: '#/components/schemas/DepartmentInput')),
        responses: [
            new OAS\Response(response: 201, description: 'The department created', content: new OAS\MediaType\Json(ref: '#/components/schemas/Department')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, description: 'A team not yours', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 409, description: 'A department with this name exists', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
        ],
    )]
    public function create(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Organizations\Entity expected, got ' . get_debug_type($resource));
        }

        $parsedBody = \Core\Request::getParsedBody($request);
        if (!is_array($parsedBody)) {
            throw new Range('An organization is expected');
        }

        $organization = new Entity([], true);
        $organization->setUserId($resource->getUserId());
        $organization = $organization->fromArray($parsedBody);

        //--- Its teams checked before any change
        $userTeams = (new \Teams\Mapper($this->getModule('db')))->getByUserId((int) $request->getAttribute('loggedUserId'));
        $teamIds = self::teamIds($parsedBody['teams'] ?? [], $userTeams);

        try {
            $mapper = new Mapper($this->getModule('db'));
            $newOrg = $mapper->save($organization);
        } catch (\PDOException $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                trigger_error('Cannot create organization: ' . $e->getMessage());
                throw new Conflict('Organization already exist');
            }
            throw $e;
        }

        //--- (de)Attach teams
        $mapper = new \OrganizationsTeams\Mapper($this->getModule('db'));
        $mapper->updateTeams($newOrg, $teamIds, $userTeams);

        $response->getBody()->write($newOrg->toJson());
        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * Update an organization, and its teams: the form's checked ones (none checked: no `teams`), the user's own or
     * attached already; a team removed: one the user can read (its hidden votes would show in the periods before and
     * after)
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
     * @throws Range
     * @throws Forbidden A team neither the user's nor attached already, or a team removed the user can't read
     */
    #[OAS\Operation\Put(
        path: '/api/organizations/{id}',
        operationId: 'updateDepartment',
        summary: 'Update a department and its teams',
        description: "Its teams replaced by `teams`: yours, or attached already; a team that isn't yours can't be removed (an administrator removes it)",
        tags: ['Departments'],
        parameters: [new OAS\Parameter(name: 'id', description: "The department's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(ref: '#/components/schemas/DepartmentInput')),
        responses: [
            new OAS\Response(response: 200, description: 'The department updated', content: new OAS\MediaType\Json(ref: '#/components/schemas/Department')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, description: "Not this department, a team not yours added, or one removed", content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 409, description: 'A department with this name exists', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
        ],
    )]
    public function update(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Organizations\Entity expected, got ' . get_debug_type($resource));
        }

        $id = (int) $args['id'];
        if ($resource->getId() !== $id) {
            throw new NotFound('Organization does not exist');
        }

        $parsedBody = \Core\Request::getParsedBody($request);
        if (!is_array($parsedBody)) {
            throw new Range('An organization is expected');
        }
        $organization = $resource->fromArray($parsedBody);

        //--- Its teams checked before any change
        $userId = (int) $request->getAttribute('loggedUserId');
        $userTeams = (new \Teams\Mapper($this->getModule('db')))->getByUserId($userId);
        $orgTeamsMapper = new \OrganizationsTeams\Mapper($this->getModule('db'));
        $attached = array_map('intval', $orgTeamsMapper->getTeamsByOrganization($resource)->toArray('team_id'));
        $readable = Morale::readableTeams($this->getModule('db'), $userId, $attached);
        $teamIds = self::teamIds($parsedBody['teams'] ?? [], $userTeams, $attached, $readable);

        try {
            $mapper = new Mapper($this->getModule('db'));
            $newOrg = $mapper->update($organization);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new Conflict('Organization already exist');
            }

            throw $e;
        }

        //--- (de)Attach teams
        $orgTeamsMapper->updateTeams($resource, $teamIds, $userTeams, $readable);

        $response->getBody()->write($newOrg->toJson());
        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }

    /**
     * The teams asked for an organization (its form's checkboxes): the user's own, or attached already; the ones left out
     * of the attached ones, removed: the ones the user can read only
     *
     * @param mixed $teams The request's `teams`
     * @param \Teams\Entities $userTeams The user's teams
     * @param int[] $attached The organization's teams already
     * @param int[] $readable The attached teams the user can read ({@see Morale::readableTeams()})
     *
     * @return int[]
     *
     * @throws Range Not a list of IDs
     * @throws Forbidden A team neither the user's nor attached already, or a team removed the user can't read
     */
    private static function teamIds(mixed $teams, \Teams\Entities $userTeams, array $attached = [], array $readable = []): array
    {
        if (!is_array($teams)) {
            throw new Range('"teams" must be a list of team IDs');
        }

        $allowed = $attached;
        /** @var \Teams\Entity $team */
        foreach ($userTeams as $team) {
            $allowed[] = $team->getId();
        }

        $ids = [];
        foreach ($teams as $id) {
            if (!is_numeric($id)) {
                throw new Range('"teams" must be a list of team IDs');
            }
            $id = (int) $id;
            if (!in_array($id, $allowed, true)) {
                throw new Forbidden("Team #$id does not belong to the current user");
            }
            $ids[] = $id;
        }

        \OrganizationsTeams\Mapper::checkRemoved($attached, $ids, $userTeams, $readable);

        return array_values(array_unique($ids));
    }

    /**
     * Get the Teams of an Organization
     *
     * @param Request $request
     * @param Response $response
     *
     * @return Response
     *
     * @throws Conflict
     * @throws Runtime
     * @throws BadRequest
     * @throws Range
     */
    #[OAS\Operation\Get(
        path: '/api/organizations/{id}/teams',
        operationId: 'listDepartmentTeams',
        summary: "List a department's teams",
        tags: ['Departments'],
        parameters: [new OAS\Parameter(name: 'id', description: "The department's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 200, description: 'Its teams', content: new OAS\MediaType\Json(type: 'array', items: new OAS\Schema\Items(ref: '#/components/schemas/DepartmentTeam'))),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function getTeams(Request $request, Response $response): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Organizations\Entity expected, got ' . get_debug_type($resource));
        }
        $mapper = new \OrganizationsTeams\Mapper($this->getModule('db'));
        $orgs = $mapper->getTeamsByOrganization($resource);

        $response->getBody()->write($orgs->toJson());
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Add a Team to an Organization
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict
     * @throws Runtime
     * @throws BadRequest
     * @throws Range
     * @throws Forbidden
     */
    #[OAS\Operation\Post(
        path: '/api/organizations/{id}/teams',
        operationId: 'addDepartmentTeam',
        summary: 'Add one of your teams to a department',
        tags: ['Departments'],
        parameters: [new OAS\Parameter(name: 'id', description: "The department's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(ref: '#/components/schemas/DepartmentTeam')),
        responses: [
            new OAS\Response(response: 201, description: 'The team added', content: new OAS\MediaType\Json(ref: '#/components/schemas/DepartmentTeam')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, description: "Not this department, or a team not yours", content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 409, description: 'In the department already', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 416, description: 'An unknown team', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function addTeam(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Organizations\Entity expected, got ' . get_debug_type($resource));
        }

        $parsedBody = \Core\Request::getParsedBody($request);
        if (!is_array($parsedBody)) {
            throw new Range('An organization\'s team is expected');
        }

        $organizationTeam = new \OrganizationsTeams\Entity($parsedBody);
        if ($organizationTeam->getOrganizationId() !== $resource->getOrganizationId()) {
            throw new Forbidden('Mismatched organization_id');
        }

        try {
            $team = (new \Teams\Mapper($this->getModule('db')))
                ->getById((int) $organizationTeam->getTeamId());
        } catch (\Exception $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
            throw new Range("Team {$organizationTeam->getTeamId()} does not exist");
        }

        $ownership = (new \Ownership\Mapper($this->getModule('db')))
            ->getByTeamId($team->getTeamId());

        if (!in_array($resource->getUserId(), $ownership->getUserIds(\Auth\Acl::RESOURCE_TEAMS), true)) {
            throw new Forbidden("Team #{$team->getTeamId()} does not belong to current user #{$resource->getUserId()}");
        }

        try {
            $mapper = new \OrganizationsTeams\Mapper($this->getModule('db'));
            $newTeam = $mapper->save($organizationTeam);
        } catch (\PDOException $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                trigger_error('Cannot create organization/team: ' . $e->getMessage());
                throw new Conflict('Organization/team already exist');
            }
            throw $e;
        }

        $response->getBody()->write($newTeam->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * Delete an Organization
     *
     * @param Request $request
     * @param Response $response
     *
     * @param array $args
     *
     * @return Response
     *
     * @throws Forbidden|NotFound
     * @throws Runtime
     * @throws Range|Conflict
     */
    #[OAS\Operation\Delete(
        path: '/api/organizations/{id}',
        operationId: 'deleteDepartment',
        summary: 'Delete a department',
        description: 'Not in production (`403`)',
        tags: ['Departments'],
        parameters: [new OAS\Parameter(name: 'id', description: "The department's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 204, description: 'Deleted'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 409, ref: '#/components/responses/Conflict'),
        ],
    )]
    public function delete(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Organizations\Entity expected, got ' . get_debug_type($resource));
        }

        $id = (int) $args['id'];
        if ($resource->getId() !== $id) {
            throw new Conflict('Inconsistent Id: expected ' . $id);
        }

        $mapper = new Mapper($this->getModule('db'));
        $mapper->delete($id);

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

}
