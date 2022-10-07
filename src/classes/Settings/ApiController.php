<?php
/**
 * Class ApiController
 *
 * @package Settings
 */

namespace Settings;

use Core\Controller\Api;

use Core\Exception\BadRequest as BadRequestException;
use Core\Exception\Forbidden as ForbiddenException;
use Core\Exception\NotFound as NotFoundException;
use Core\Exception\NotImplemented as NotImplementedException;
use Core\Exception\Range as RangeException;
use Core\Exception\Runtime as RuntimeException;
use Core\Exception\Unprocessable as UnprocessableException;

use Core\Exception\Conflict;
use Core\Exception\NotFound;
use Core\Exception\Range;
use Core\Exception\NotImplemented;
use Core\Exception\Runtime;

use Fig\Http\Message\StatusCodeInterface;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

use Core\Patch;

/**
 * Class Controller
 *
 * @package Settings
 */
class ApiController extends Api
{

    /**
     * Get all Settings of a @link ResourceInterface
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     *
     * @throws NotImplemented
     * @throws Runtime
     * @throws \ReflectionException
     * @link ResourceInterface
     */
    public function getAll(Request $request, Response $response, array $args): Response
    {
        /** @var $resource \Core\DatabaseEntity|ResourceInterface */
        $resource = $request->getAttribute('resource');

        if (!$resource instanceof Entities) {
            throw new Runtime('\Settings\Entities expected, got ' . get_class($resource));
        }

        $response->getBody()->write(json_encode($resource->toArray()));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Get ALL Settings by domain
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     *
     * @throws NotImplemented
     * @throws Runtime
     * @throws \ReflectionException
     * @link ResourceInterface
     */
    public function getByDomain(Request $request, Response $response, array $args): Response
    {
        $mapper = new Mapper($this->getModule('db'));
        $settings = $mapper->getByDomain($args['domain']);

        $response->getBody()->write($settings->toJson());
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Get ONE Setting by domain/key
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     *
     * @throws NotImplemented
     * @throws Runtime
     * @throws \ReflectionException
     * @link ResourceInterface
     */
    public function getByDomainKey(Request $request, Response $response, array $args): Response
    {
        $mapper = new Mapper($this->getModule('db'));
        $setting = $mapper->getByDomainKey($args['domain'], $args['key']);

        $response->getBody()->write($setting->toJson());
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Get one Setting of a @link ResourceInterface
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

        if (!$resource instanceof Entity) {
            throw new Runtime('\Settings\Entity expected, got ' . get_class($resource));
        }

        $response->getBody()->write(json_encode($resource->toArray()));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Create a setting
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws BadRequestException
     * @throws NotImplemented
     * @throws Range
     * @throws Runtime
     * @throws UnprocessableException
     */
    public function create(Request $request, Response $response, array $args): Response
    {
        /* @var $resource Entity */
        $parsedBody = \Core\Request::getParsedBody($request);
        unset($parsedBody['setting_id']);
        $setting = Entity::factory()->fromArray($parsedBody);

        try {
            $mapper = new Mapper($this->getModule('db'));
            $newSetting = $mapper->save($setting);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new UnprocessableException("Setting {$setting->getDomain()}/{$setting->getKey()} already exists");
            }

            throw $e;
        }

        $response->getBody()->write($newSetting->toJson());
        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * Delete a Setting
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

        $mapper = new Mapper($this->getModule('db'));
        $mapper->delete($resource);

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * Update a setting
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     * @throws NotImplemented
     * @throws \ReflectionException
     * @throws Conflict
     * @throws UnprocessableException|BadRequestException
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        /** @var $resource \Core\DatabaseEntity|ResourceInterface */
        $resource = $request->getAttribute('resource');

        if (!$resource instanceof Entity) {
            throw new Runtime('\Settings\Entity expected, got ' . get_class($resource));
        }

        /* @var $resource Entity */
        $parsedBody = \Core\Request::getParsedBody($request);
        $setting = $resource->fromArray($parsedBody);
        if ($resource->getId() !== $setting->getId()) {
            throw new UnprocessableException('setting_id are not consistent');
        }
        if ($resource->getDomain() !== $setting->getDomain()) {
            throw new UnprocessableException('domain are not consistent');
        }
        if ($resource->getKey() !== $setting->getKey()) {
            throw new UnprocessableException('key are not consistent');
        }

        try {
            $mapper = new Mapper($this->getModule('db'));
            $newSetting = $mapper->update($setting);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new Conflict('Setting already exist');
            }

            throw $e;
        }

        $response->getBody()->write($newSetting->toJson());
        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }

    /**
     * Patch api/settings/env/is_under_maintenance
     * [ { "op": "replace", "path": "/value", "value": 0 } ]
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
    public function patchByDomainKey(Request $request, Response $response, array $args): Response
    {
        try {
            $mapper = new Mapper($this->getModule('db'));
            $setting = $mapper->getByDomainKey($args['domain'], $args['key']);
        } catch (NotFoundException $e) {
            $this->getModule('logger')->addError("PATCH setting {$args['domain']}/{$args['key']} does not exist");
            throw new NotFoundException('Setting does not exist');
        }

        /* @var $parsedBody \Core\Patches */
        $parsedBody = \Core\Request::getParsedBody($request);

        $this->getModule('logger')->addInfo("UPDATE setting {$args['domain']}/{$args['key']} #{$setting->getId()}");

        /** @var $patch Patch */
        foreach ($parsedBody as $patch) {
            if ($patch->getOp() !== Patch::OP_REPLACE) {
                throw new NotImplementedException('Operation ' . $patch->getOp() . ' is not supported');
            }

            try {
                $setting->set($patch->getPath(), $patch->getValue());
            } catch (NotImplementedException $e) {
                throw new NotImplementedException('Path ' . $patch->getPath() . ' is not supported');
            }
        }

        $mapper->update($setting);
        $response->getBody()->write($setting->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

}
