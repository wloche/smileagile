<?php
/**
 * Class ApiOrganizations
 *
 * @package Ownership
 */

namespace Ownership;

use Core\Controller\Api;

use Core\Exception\BadRequest as BadRequestException;
use Core\Exception\Forbidden as ForbiddenException;
use Core\Exception\NotFound as NotFoundException;
use Core\Exception\NotImplemented as NotImplementedException;
use Core\Exception\Range as RangeException;
use Core\Exception\Runtime as RuntimeException;

use Core\Patch;
use Fig\Http\Message\StatusCodeInterface;
use PDOException;

use Core\Exception\Conflict;
use Core\Exception\NotFound;
use Core\Exception\Range;
use Core\Exception\NotImplemented;
use Core\Exception\Runtime;

use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

use Auth\MultiProprietaryInterface;

/**
 * Class Controller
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
     * @throws \ReflectionException
     * @throws Range
     * @link ResourceInterface
     *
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
            throw new NotFound('Resource does not exist');
        }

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
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function getOne(Request $request, Response $response, array $args): Response
    {
        /** @var $resource \Core\DatabaseEntity|ResourceInterface */
        $resource = $request->getAttribute('resource');

        if (!$resource instanceof MultiProprietaryInterface) {
            throw new Runtime('\Auth\MultiProprietaryInterface expected, got ' . get_class($resource));
        }

        $id = (int) $args['resource_id'];
        if ($resource->getId() !== $id) {
            throw new NotFound('Resource does not exist');
        }

        $ownershipId = (int) $args['ownership_id'];
        $mapper = new Mapper($this->getModule('db'));
        $ownership = $mapper->getById($ownershipId);

        $response->getBody()->write(json_encode($ownership->toArray()));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Create an Ownership on a @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict
     * @throws Runtime
     * @throws BadRequest
     * @throws Range|NotFound
     * @link ResourceInterface
     */
    public function create(Request $request, Response $response, array $args): Response
    {
        /** @var $resource \Core\DatabaseEntity|ResourceInterface */
        $resource = $request->getAttribute('resource');

        if (!$resource instanceof MultiProprietaryInterface) {
            throw new Runtime('\Auth\MultiProprietaryInterface expected, got ' . get_class($resource));
        }

        $id = (int) $args['resource_id'];
        if ($resource->getId() !== $id) {
            throw new NotFound('Resource does not exist');
        }

        /* @var $parsedBody array */
        $parsedBody = \Core\Request::getParsedBody($request);

        if ($parsedBody['user_id'] === 'current') {
            $parsedBody['user_id'] = $request->getAttribute('loggedUserId');
        }

        $ownership = new Entity($parsedBody);
        if ($ownership->getResource() != $resource->getResourceId()) {
            throw new Conflict("Inconsistent resource between the resource and the payload");
        }
        if ($ownership->getResourceId() != $id) {
            throw new Conflict("Inconsistent id between the resource and the payload");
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
     * Delete a Team
     *
     * @param Request $request
     * @param Response $response
     *
     * @param array $args
     *
     * @return Response
     *
     * @throws NotFound
     * @throws Runtime
     * @throws Range
     */
    public function delete(Request $request, Response $response, array $args): Response
    {
        /** @var $resource \Core\DatabaseEntity|ResourceInterface */
        $resource = $request->getAttribute('resource');

        if (!$resource instanceof MultiProprietaryInterface) {
            throw new Runtime('\Auth\MultiProprietaryInterface expected, got ' . get_class($resource));
        }

        $id = (int) $args['resource_id'];
        if ($resource->getId() !== $id) {
            throw new NotFound('Resource does not exist');
        }

        $ownership_id = (int) $args['ownership_id'];
        $mapper = new Mapper($this->getModule('db'));
        $mapper->deleteById($ownership_id);

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * Update ALL ownership the given resource
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     * @throws BadRequest
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     * @throws NotImplemented
     * @throws \ReflectionException
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        /** @var $resource \Core\DatabaseEntity|ResourceInterface */
        $resource = $request->getAttribute('resource');

        if (!$resource instanceof MultiProprietaryInterface) {
            throw new Runtime('\Auth\MultiProprietaryInterface expected, got ' . get_class($resource));
        }

        $id = (int) $args['resource_id'];
        if ($resource->getId() !== $id) {
            throw new NotFound('Resource does not exist');
        }

        /* @var $parsedBody array */
        $parsedBody = \Core\Request::getParsedBody($request);

        if (!is_array($parsedBody)) {
            throw new Range("List of ownership is expected");
        }

        //--- Sanity checks on ownership entity
        $entities = new Entities();
        foreach ($parsedBody as $entity) {
            $entities->addEntity(new Entity($entity));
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
     * Patch
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws BadRequestException
     * @throws NotFoundException
     * @throws NotImplementedException
     * @throws RangeException
     * @throws RuntimeException
     * @throws ForbiddenException
     */
    public function patch(Request $request, Response $response, array $args): Response
    {
        $ownership_id = $args['ownership_id'];

        /* @var $parsedBody \Core\Patches */
        $parsedBody = \Core\Request::getParsedBody($request);

        try {
            $mapper = new Mapper($this->getModule('db'));
            $entity = $mapper->getById($ownership_id);
        } catch (NotFoundException $e) {
            $this->getModule('logger')->addError("PATCH user #$ownership_id does not exist");
            throw new NotFoundException('Ownership does not exist');
        }

        if ($entity->getUserId() !== $request->getAttribute('loggedUserId')) {
            throw new ForbiddenException('Ownership does not belong to logged user');
        }

        /** @var $patch Patch */
        foreach ($parsedBody as $patch) {
            if ($patch->getOp() !== Patch::OP_REPLACE) {
                throw new NotImplementedException('Operation ' . $patch->getOp() . ' is not supported');
            }

            try {
                $entity->set($patch->getPath(), $patch->getValue());
            } catch (NotImplementedException $e) {
                throw new NotImplementedException('Path ' . $patch->getPath() . ' is not supported');
            }
        }

        $mapper->update($entity);
        $response->getBody()->write($entity->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

}
