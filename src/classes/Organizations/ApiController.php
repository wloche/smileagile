<?php
/**
 * Class ApiOrganizations
 *
 * @package Organizations
 */

namespace Organizations;

use Fig\Http\Message\StatusCodeInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

use Core\Env;

use Core\Exception\Forbidden;
use Core\Exception\NotFound;
use Core\Exception\Range;
use Core\Exception\BadRequest;
use Core\Exception\NotImplemented;
use Core\Exception\Conflict;
use Core\Exception\Runtime;

/**
 * Class Controller
 *
 * @package Teams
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
    public function getAll(Request $request, Response $response): Response
    {
        /* @var $resource Entities */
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
    public function getOne(Request $request, Response $response): Response
    {
        /* @var $resource Entitiy */
        $resource = $request->getAttribute('resource');

        $response->getBody()->write($resource->toJson());
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Create an Organization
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
     * @throws NotImplemented
     */
    public function create(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Organizations\Entity expected, got ' . get_class($resource));
        }

        /* @var $parsedBody \Core\Patches */
        $parsedBody = \Core\Request::getParsedBody($request);

        $organization = new Entity([], true);
        $organization->setUserId($resource->getUserId());
        $organization = $organization->fromArray($parsedBody);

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
        $mapper = new \Teams\Mapper($this->getModule('db'));
        $userTeams = $mapper->getByUserId($request->getAttribute('loggedUserId'));

        $mapper = new \OrganizationsTeams\Mapper($this->getModule('db'));
        $mapper->updateTeams($newOrg, $parsedBody['teams'] ?? [], $userTeams);

        $response->getBody()->write($newOrg->toJson());
        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * Update an organization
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
            $newOrg = $mapper->update($organization);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new Conflict('Organization already exist');
            }

            throw $e;
        }

        //--- (de)Attach teams
        $mapper = new \Teams\Mapper($this->getModule('db'));
        $userTeams = $mapper->getByUserId($request->getAttribute('loggedUserId'));

        $mapper = new \OrganizationsTeams\Mapper($this->getModule('db'));
        $mapper->updateTeams($resource, $parsedBody['teams'], $userTeams);

        $response->getBody()->write($newOrg->toJson());
        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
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
    public function getTeams(Request $request, Response $response): Response
    {
        /* @var $resource Entity */
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Organizations\Entity expected, got ' . get_class($resource));
        }
        $mapper = new \OrganizationsTeams\Mapper($this->getModule('db'));
        $orgs = $mapper-> getTeamsByOrganization($resource);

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
    public function addTeam(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Organizations\Entity expected, got ' . get_class($resource));
        }

        /* @var $parsedBody \Core\Patches */
        $parsedBody = \Core\Request::getParsedBody($request);

        $organizationTeam = new \OrganizationsTeams\Entity($parsedBody);
        if ($organizationTeam->getOrganizationId() !== $resource->getOrganizationId()) {
            throw new Forbidden('Mismatched organization_id');
        }

        try {
            $team = (new \Teams\Mapper($this->getModule('db')))
                ->getById($organizationTeam->getTeamId());
        } catch (\Exception $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
            throw new Range("Team {$organizationTeam->getTeamId()} does not exist");
        }

        $ownership = (new \Ownership\Mapper($this->getModule('db')))
            ->getByTeamId($team->getTeamId());

        if (!in_array($resource->getUserId(), $ownership->getUserIds(\Auth\Acl::RESOURCE_TEAMS))) {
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
    public function delete(Request $request, Response $response, array $args): Response
    {
        /* @var $resource Entity */
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Organizations\Entity expected, got ' . get_class($resource));
        }

        $id = (int) $args['id'];
        if ($resource->getId() != $id) {
            throw new Conflict('Inconsistent Id: expected ' . $id);
        }

        $mapper = new Mapper($this->getModule('db'));
        $mapper->delete($id);

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

}