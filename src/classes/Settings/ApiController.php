<?php
/**
 * Class ApiController
 *
 * @package Settings
 */

declare(strict_types=1);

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
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

use Core\Patch;
use OpenApi\Spec as OAS;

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
    #[OAS\Operation\Get(
        path: '/api/settings',
        operationId: 'listSettings',
        summary: 'List the settings',
        tags: ['Administration'],
        responses: [
            new OAS\Response(response: 200, description: 'The settings', content: new OAS\MediaType\Json(type: 'array', items: new OAS\Schema\Items(ref: '#/components/schemas/Setting'))),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function getAll(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entities) {
            throw new Runtime('\Settings\Entities expected, got ' . get_debug_type($resource));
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
    #[OAS\Operation\Get(
        path: '/api/settings/{domain}',
        operationId: 'listDomainSettings',
        summary: "List a domain's settings",
        tags: ['Administration'],
        parameters: [new OAS\Parameter(name: 'domain', in: 'path', required: true, schema: new OAS\Schema(type: 'string', pattern: '^[a-z_-]+$', example: 'sprints'))],
        responses: [
            new OAS\Response(response: 200, description: 'Its settings', content: new OAS\MediaType\Json(type: 'array', items: new OAS\Schema\Items(ref: '#/components/schemas/Setting'))),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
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
    #[OAS\Operation\Get(
        path: '/api/settings/{domain}/{key}',
        operationId: 'getSetting',
        summary: 'Get a setting',
        tags: ['Administration'],
        parameters: [
            new OAS\Parameter(name: 'domain', in: 'path', required: true, schema: new OAS\Schema(type: 'string', pattern: '^[a-z_-]+$', example: 'sprints')),
            new OAS\Parameter(name: 'key', in: 'path', required: true, schema: new OAS\Schema(type: 'string', pattern: '^[a-z_-]+$', example: 'num')),
        ],
        responses: [
            new OAS\Response(response: 200, description: 'The setting', content: new OAS\MediaType\Json(ref: '#/components/schemas/Setting')),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    #[OAS\Operation\Get(
        path: '/api/settings/env/is_under_maintenance',
        operationId: 'getMaintenance',
        summary: 'Is the site under maintenance?',
        security: [],
        tags: [\ApiDocs\Spec::SERVER_ONLY],
        responses: [
            new OAS\Response(response: 200, description: 'The setting: `1`, under maintenance', content: new OAS\MediaType\Json(ref: '#/components/schemas/Setting')),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    #[OAS\Operation\Get(
        path: '/api/settings/database/version',
        operationId: 'getDatabaseVersion',
        summary: "The database schema's version",
        description: 'Its upgrades applied up to it (`scripts/database/upgrades`)',
        security: [],
        tags: [\ApiDocs\Spec::SERVER_ONLY],
        responses: [
            new OAS\Response(response: 200, description: 'The setting', content: new OAS\MediaType\Json(ref: '#/components/schemas/Setting')),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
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
    #[OAS\Operation\Get(
        path: '/api/settings/{id}',
        operationId: 'getSettingById',
        summary: 'Get a setting by its ID',
        tags: ['Administration'],
        parameters: [new OAS\Parameter(name: 'id', in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 200, description: 'The setting', content: new OAS\MediaType\Json(ref: '#/components/schemas/Setting')),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function getOne(Request $request, Response $response, array $args): Response
    {
        $resource = self::setting($request);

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
    #[OAS\Operation\Post(
        path: '/api/settings',
        operationId: 'createSetting',
        summary: 'Create a setting',
        tags: ['Administration'],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(ref: '#/components/schemas/Setting')),
        responses: [
            new OAS\Response(response: 201, description: 'The setting created', content: new OAS\MediaType\Json(ref: '#/components/schemas/Setting')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
            new OAS\Response(response: 422, description: 'It exists already', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function create(Request $request, Response $response, array $args): Response
    {
        $parsedBody = \Core\Request::getParsedObject($request);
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
    #[OAS\Operation\Delete(
        path: '/api/settings/{id}',
        operationId: 'deleteSetting',
        summary: 'Delete a setting',
        tags: ['Administration'],
        parameters: [new OAS\Parameter(name: 'id', in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 204, description: 'Deleted'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function delete(Request $request, Response $response, array $args): Response
    {
        $resource = self::setting($request);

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
    #[OAS\Operation\Put(
        path: '/api/settings/{id}',
        operationId: 'updateSetting',
        summary: 'Update a setting',
        description: 'Its ID, domain and key unchanged',
        tags: ['Administration'],
        parameters: [new OAS\Parameter(name: 'id', in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(ref: '#/components/schemas/Setting')),
        responses: [
            new OAS\Response(response: 200, description: 'The setting updated', content: new OAS\MediaType\Json(ref: '#/components/schemas/Setting')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 409, ref: '#/components/responses/Conflict'),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
            new OAS\Response(response: 422, description: 'Its ID, domain or key changed', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function update(Request $request, Response $response, array $args): Response
    {
        $resource = self::setting($request);
        $setting = $resource->fromArray(\Core\Request::getParsedObject($request));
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
    #[OAS\Operation\Patch(
        path: '/api/settings/env/is_under_maintenance',
        operationId: 'setMaintenance',
        summary: 'Put the site under maintenance, or back',
        description: 'JSON Patch, `replace` on `/value`: 1, under maintenance (the pages read only); 0, back',
        security: [],
        tags: [\ApiDocs\Spec::SERVER_ONLY],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(
            type: 'array',
            items: new OAS\Schema\Items(ref: '#/components/schemas/Patch'),
            example: [['op' => 'replace', 'path' => '/value', 'value' => 0]],
        )),
        responses: [
            new OAS\Response(response: 200, description: 'The setting updated', content: new OAS\MediaType\Json(ref: '#/components/schemas/Setting')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 501, ref: '#/components/responses/NotImplemented'),
        ],
    )]
    public function patchByDomainKey(Request $request, Response $response, array $args): Response
    {
        try {
            $mapper = new Mapper($this->getModule('db'));
            $setting = $mapper->getByDomainKey($args['domain'], $args['key']);
        } catch (NotFoundException $e) {
            $this->getModule('logger')->error("PATCH setting {$args['domain']}/{$args['key']} does not exist");
            throw new NotFoundException('Setting does not exist');
        }

        /* @var $parsedBody \Core\Patches */
        $parsedBody = \Core\Request::getParsedBody($request);

        $this->getModule('logger')->info("UPDATE setting {$args['domain']}/{$args['key']} #{$setting->getId()}");

        /** @var Patch $patch */
        foreach ($parsedBody as $patch) {
            if ($patch->getOp() !== Patch::OP_REPLACE) {
                throw new NotImplementedException('Operation ' . $patch->getOp() . ' is not supported');
            }

            try {
                $setting->set((string) $patch->getPath(), $patch->getValue());
            } catch (NotImplementedException $e) {
                throw new NotImplementedException('Path ' . $patch->getPath() . ' is not supported');
            }
        }

        $mapper->update($setting);
        $response->getBody()->write($setting->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_OK);
    }

    /**
     * The path's setting, as loaded by the ACL
     *
     * @param Request $request
     * @return Entity
     *
     * @throws Runtime Not a setting
     */
    private static function setting(Request $request): Entity
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Settings\Entity expected, got ' . get_debug_type($resource));
        }

        return $resource;
    }

}
