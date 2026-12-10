<?php
/**
 * Class ApiController
 *
 * @package Surveys
 */

declare(strict_types=1);

namespace Surveys;

use Core\Exception\Conflict;
use Core\Exception\Forbidden;
use Core\Exception\Range;
use Core\Exception\Runtime;
use Core\Exception\NotFound;
use Core\Exception\NotImplemented;

use Core\Patch;
use Core\Settings;

use Fig\Http\Message\StatusCodeInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use OpenApi\Spec as OAS;

/**
 * Class ApiController
 *
 * A team's surveys, the REST routes (under /api)
 *
 * @package Surveys
 */
class ApiController extends \Core\Controller\Api
{
    /**
     * Get all the Surveys
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Runtime  No team resource
     * @throws Range The limit not positive
     */
    #[OAS\Operation\Get(
        path: '/api/teams/{team_id}/surveys',
        operationId: 'listSurveys',
        summary: "List a team's surveys",
        description: 'The latest first',
        tags: ['Surveys'],
        parameters: [
            new OAS\Parameter(ref: '#/components/parameters/team_id'),
            new OAS\Parameter(name: 'is_closed', description: 'The closed ones only (true), the open ones only (false)', in: 'query', schema: new OAS\Schema(type: 'boolean')),
            new OAS\Parameter(name: 'limit', description: 'How many, the settings\' number of sprints by default', in: 'query', schema: new OAS\Schema(type: 'integer', minimum: 1)),
        ],
        responses: [
            new OAS\Response(response: 200, description: 'Its surveys', content: new OAS\MediaType\Json(type: 'array', items: new OAS\Schema\Items(ref: '#/components/schemas/Survey'))),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 416, description: 'The limit not positive', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function getAll(Request $request, Response $response, array $args): Response
    {
        $team = self::team($request);

        $is_closed = \Core\Request::getQueryParam($request, 'is_closed', \Core\Request::TYPE_BOOL);
        $limit = \Core\Request::getQueryParam($request, 'limit', \Core\Request::TYPE_INT)
            ?: (int) Settings::getInstance()->sprints->num;
        $mapper = new Mapper($this->getModule('db'));
        $surveys = $mapper->getByTeamId($team->getTeamId(), $is_closed, $limit);

        $res = [];
        /* @var $survey Entity */
        foreach ($surveys as $survey) {
            $res[] = $survey->toArray();
        }
        $response->getBody()->write(json_encode($res));

        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Create a Survey
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception
     * @throws \Core\Exception\BadRequest
     */
    #[OAS\Operation\Post(
        path: '/api/teams/{team_id}/surveys',
        operationId: 'createSurvey',
        summary: 'Create a survey',
        description: 'Its voting link from its UUID. A daily limit applies',
        tags: ['Surveys'],
        parameters: [new OAS\Parameter(ref: '#/components/parameters/team_id')],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(
            required: ['name'],
            properties: [
                new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string', example: 'Sprint 2026 WK48 Phoenix')),
                new OAS\Property(property: 'is_closed', schema: new OAS\Schema(type: 'boolean', description: 'A past sprint imported')),
                new OAS\Property(property: 'valid_from', schema: new OAS\Schema(type: 'string', format: 'date')),
                new OAS\Property(property: 'valid_to', schema: new OAS\Schema(type: 'string', format: 'date')),
            ],
        )),
        responses: [
            new OAS\Response(response: 201, description: 'The survey created', content: new OAS\MediaType\Json(ref: '#/components/schemas/Survey')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 409, description: 'A survey with this name exists', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
            new OAS\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
    public function create(Request $request, Response $response, array $args): Response
    {
        $team = self::team($request);

        //--- Its creator's daily limit (Users\Limits): checked now, counted once created (not a name taken)
        $userId = (int) $request->getAttribute('loggedUserId');
        $limits = new \Users\Limits($this->getModule('db'));
        $limits->check($userId, \Users\Limits::SURVEY);

        $survey = new Entity(['team_id' => $team->getTeamId()] + self::surveyFields($request));

        try {
            $mapper = new Mapper($this->getModule('db'));
            $newSurvey = $mapper->save($survey);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new Conflict('Survey already exist');
            }

            throw $e;
        }
        $limits->count($userId, \Users\Limits::SURVEY);

        $response->getBody()->write($newSurvey->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * Update a Survey
     *
     * Body must be as:
     * [
     *   { "op": "replace", "path": "/is_closed", "value": 1 },
     *   { "op": "replace", "path": "/valid_from", "value": "2020-04-06" }
     * ]
     *
     * @see https://williamdurand.fr/2014/02/14/please-do-not-patch-like-an-idiot/
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws NotFound
     * @throws NotImplemented
     * @throws Runtime
     * @throws \Core\Exception\BadRequest
     * @throws \Core\Exception\Range
     * @throws Conflict
     */
    #[OAS\Operation\Patch(
        path: '/api/teams/{team_id}/surveys/{survey_uuid}',
        operationId: 'updateSurvey',
        summary: 'Update a survey: close it, reopen it, rename it',
        description: 'JSON Patch, `replace` only, on `/is_closed`, `/name` or `/valid_from`',
        tags: ['Surveys'],
        parameters: [new OAS\Parameter(ref: '#/components/parameters/team_id'), new OAS\Parameter(ref: '#/components/parameters/survey_uuid')],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(
            type: 'array',
            items: new OAS\Schema\Items(ref: '#/components/schemas/Patch'),
            example: [['op' => 'replace', 'path' => '/is_closed', 'value' => 1]],
        )),
        responses: [
            new OAS\Response(response: 200, description: 'The survey updated', content: new OAS\MediaType\Json(ref: '#/components/schemas/Survey')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 409, description: "Not this team's survey", content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
            new OAS\Response(response: 501, ref: '#/components/responses/NotImplemented'),
        ],
    )]
    public function update(Request $request, Response $response, array $args): Response
    {
        $team = self::team($request);

        $survey_uuid = $args['survey_uuid'];

        /* @var $parsedBody \Core\Patches */
        $parsedBody = \Core\Request::getParsedBody($request);

        $this->getModule('logger')->info("UPDATE survey UUID #$survey_uuid");

        try {
            $mapper = new Mapper($this->getModule('db'));
            $survey = $mapper->getByUuid($survey_uuid);
        } catch (NotFound $e) {
            $this->getModule('logger')->error("POST vote for survey #$survey_uuid does not exist");
            throw new NotFound("Survey does not exist");
        }

        if ($survey->getTeamId() !== $team->getTeamId()) {
            throw new Conflict("Survey's team_id <> team_id");
        }

        $this->getModule('logger')->info("UPDATE survey #{$survey->getId()}");

        /** @var Patch $patch */
        foreach ($parsedBody as $patch) {
            if ($patch->getOp() !== Patch::OP_REPLACE) {
                throw new NotImplemented('Operation ' . $patch->getOp() . ' is not supported');
            }

            try {
                $survey->set((string) $patch->getPath(), $patch->getValue());
            } catch (NotImplemented $e) {
                throw new NotImplemented('Path ' . $patch->getPath() . ' is not supported');
            }
        }

        $mapper->update($survey);
        $response->getBody()->write($survey->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_OK);
    }

    /**
     * Delete a Survey
     *
     * @param Request $request
     * @param Response $response
     *
     * @param array $args
     *
     * @return Response
     *
     * @throws Range Non empty Surveys can only be deleted in DEV
     * @throws NotFound
     * @throws Runtime
     * @throws Forbidden
     */
    #[OAS\Operation\Delete(
        path: '/api/teams/{team_id}/surveys/{survey_uuid}',
        operationId: 'deleteSurvey',
        summary: 'Delete a survey without votes',
        tags: ['Surveys'],
        parameters: [new OAS\Parameter(ref: '#/components/parameters/team_id'), new OAS\Parameter(ref: '#/components/parameters/survey_uuid')],
        responses: [
            new OAS\Response(response: 204, description: 'Deleted'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 416, description: 'The survey has votes', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function delete(Request $request, Response $response, array $args): Response
    {
        $survey_uuid = $args['survey_uuid'];
        $this->getModule('logger')->info("DELETE survey#$survey_uuid");

        $mapperSurveys = new Mapper($this->getModule('db'));
        $survey = $mapperSurveys->getByUuid($survey_uuid);

        $team = self::team($request);

        if ($survey->getTeamId() !== $team->getTeamId()) {
            trigger_error(
                __METHOD__ . "(): teamId={$team->getTeamId()}, SurveyUUID={$survey_uuid}. Team mismatched",
                E_USER_WARNING
            );
            throw new NotFound("Survey uuid='{$survey_uuid}' does not exist");
        }

        $mapperVotes = new \Votes\Mapper($this->getModule('db'));
        $nbVotes = $mapperVotes->getCountBySurveyId($survey->getSurveyId());

        if ($nbVotes) {
            throw new Range('Non empty Surveys cannot be deleted');
        }

        $mapperSurveys->delete($survey);

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * The path's team: loaded and its permission checked by the middlewares ({@see \Core\ResourcesMiddleware}, a
     * missing team a 404), never read again from {team_id}
     *
     * @param Request $request
     *
     * @return \Teams\Entity
     *
     * @throws Runtime No team resource
     */
    private static function team(Request $request): \Teams\Entity
    {
        $team = $request->getAttribute('resource');
        if (!$team instanceof \Teams\Entity) {
            throw new Runtime('\Teams\Entity expected, got ' . get_debug_type($team));
        }

        return $team;
    }

    /**
     * A new survey's fields from the request's body: its name, dates and state (a team's import sends them). Never its
     * ID, its team (the path's) nor its UUID: the voting link is the app's
     *
     * @param Request $request
     *
     * @return array{name?: mixed, is_closed?: mixed, valid_from?: mixed, valid_to?: mixed}
     *
     * @throws \Core\Exception\BadRequest Not a JSON body
     */
    private static function surveyFields(Request $request): array
    {
        $parsedBody = \Core\Request::getParsedBody($request);
        if (!is_array($parsedBody)) {
            return [];
        }

        return array_intersect_key($parsedBody, array_flip(['name', 'is_closed', 'valid_from', 'valid_to']));
    }

}