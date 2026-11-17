<?php
/**
 * Class Controller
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

/**
 * Class Controller
 *
 * @package Surveys
 */
class Controller extends \Core\Controller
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
     * @throws NotFound
     * @throws Range The limit not positive
     */
    public function getAll(Request $request, Response $response, array $args): Response
    {
        $team_id = (int) $args['team_id'];

        try {
            $mapper = new \Teams\Mapper($this->getModule('db'));
            $team = $mapper->getById($team_id);
        } catch (NotFound $e) {
            $this->getModule('logger')->error("GET team #$team_id: team does not exist");
            throw new NotFound( "Team does not exist");
        }

        $is_closed = \Core\Request::getQueryParam($request, 'is_closed', \Core\Request::TYPE_BOOL);
        $limit = \Core\Request::getQueryParam($request, 'limit', \Core\Request::TYPE_INT)
            ?: (int) Settings::getInstance()->sprints->num;
        $mapper = new Mapper($this->getModule('db'));
        $surveys = $mapper->getByTeamId($team_id, $is_closed, $limit);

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
    public function create(Request $request, Response $response, array $args): Response
    {
        $team_id = (int)$args['team_id'];

        try {
            $mapper = new \Teams\Mapper($this->getModule('db'));
            $team = $mapper->getById($team_id);
        } catch (NotFound $e) {
            $this->getModule('logger')->error("POST team #$team_id a new survey, team does not exist");
            throw new NotFound( "Team does not exist");
        }

        //--- Its creator's daily limit (Users\Limits): checked now, counted once created (not a name taken)
        $userId = (int) $request->getAttribute('loggedUserId');
        $limits = new \Users\Limits($this->getModule('db'));
        $limits->check($userId, \Users\Limits::SURVEY);

        $survey = new Entity(['team_id' => $team->getTeamId()] + self::_surveyFields($request));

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
    public function update(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof \Teams\Entity) {
            throw new Runtime('\Teams\Entity expected, got ' . get_class($resource));
        }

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

        if ($survey->getTeamId() !== $resource->getId()) {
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

        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_CREATED);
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
    public function delete(Request $request, Response $response, array $args): Response
    {
        $survey_uuid = $args['survey_uuid'];
        $this->getModule('logger')->info("DELETE survey#$survey_uuid");

        $mapperSurveys = new Mapper($this->getModule('db'));
        $survey = $mapperSurveys->getByUuid($survey_uuid);

        /** @var \Teams\Entity $team */
        $team = $request->getAttribute('resource');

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
     * A new survey's fields from the request's body: its name, dates and state (a team's import sends them). Never its
     * ID, its team (the path's) nor its UUID: the voting link is the app's
     *
     * @param Request $request
     *
     * @return array{name?: mixed, is_closed?: mixed, valid_from?: mixed, valid_to?: mixed}
     *
     * @throws \Core\Exception\BadRequest Not a JSON body
     */
    private static function _surveyFields(Request $request): array
    {
        $parsedBody = \Core\Request::getParsedBody($request);
        if (!is_array($parsedBody)) {
            return [];
        }

        return array_intersect_key($parsedBody, array_flip(['name', 'is_closed', 'valid_from', 'valid_to']));
    }

}