<?php
/**
 * Class Controller
 *
 * @package Surveys
 */

namespace Surveys;

use Core\Exception\Conflict;
use Core\Patch;
use Core\Settings;
use Core\Exception\NotFound;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;
use Slim\Exception\HttpNotImplementedException;
use Slim\Exception\HttpNotFoundException;
use Slim\Exception\HttpBadRequestException;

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
     * @throws HttpNotFoundException
     */
    public function getAll(Request $request, Response $response, array $args)
    {
        $team_id = (int) $args['team_id'];

        $this->getModule('logger')->addInfo("GET surveys for team #$team_id");

        try {
            $mapper = new \Teams\Mapper($this->getModule('db'));
            $team = $mapper->getById($team_id);
        } catch (NotFound $e) {
            $this->getModule('logger')->addError("GET team #$team_id: team does not exist");
            throw new HttpNotFoundException($request, "Team does not exist");
        }

        $is_closed = \Core\Request::getQueryParam($request, 'is_closed', \Core\Request::TYPE_BOOL);
        $limit = \Core\Request::getQueryParam($request, 'limit', \Core\Request::TYPE_INT)
            ?: Settings::getInstance()->sprints->num;;
        $mapper = new Mapper($this->getModule('db'));
        $surveys = $mapper->getByTeamId($team_id, $is_closed, $limit);

        $res = [];
        /* @var $survey Entity */
        foreach ($surveys as $survey) {
            $res[] = $survey->toArray();
        }
        $response->withHeader('Content-Type', 'application/json; charset=utf-8');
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
     * @throws HttpNotFoundException
     * @throws Conflict
     */
    public function create(Request $request, Response $response, array $args)
    {
        $team_id = (int)$args['team_id'];

        $this->getModule('logger')->addInfo("POST team #$team_id a new survey");

        try {
            $mapper = new \Teams\Mapper($this->getModule('db'));
            $team = $mapper->getById($team_id);
        } catch (NotFound $e) {
            $this->getModule('logger')->addError("POST team #$team_id a new survey, team does not exist");
            throw new HttpNotFoundException($request, "Team does not exist");
        }

        $survey = new Entity(['team_id' => $team->getTeamId()] + $request->getQueryParams());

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

        $response->getBody()->write($newSurvey->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
    }

    /**
     * Update a Survey
     *
     * Body must be as:
     * [{ "op": "replace", "path": "/is_closed", "value": 1 }]
     *
     * @see https://williamdurand.fr/2014/02/14/please-do-not-patch-like-an-idiot/
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws HttpBadRequestException
     * @throws HttpNotFoundException
     * @throws HttpNotImplementedException
     */
    public function update(Request $request, Response $response, array $args)
    {
        $survey_uuid = $args['survey_uuid'];

        /* @var $parsedBody \Core\Patches */
        $parsedBody = \Core\Request::getParsedBody($request);


        $this->getModule('logger')->addInfo("UPDATE survey UUID #$survey_uuid");

        try {
            $mapper = new Mapper($this->getModule('db'));
            $survey = $mapper->getByUuid($survey_uuid);
        } catch (NotFound $e) {
            $this->getModule('logger')->addError("POST vote for survey #$survey_uuid does not exist");
            throw new HttpNotFoundException($request, "Survey does not exist");
        }

        $this->getModule('logger')->addInfo("UPDATE survey #{$survey->getId()}");

        /** @var $patch Patch */
        foreach ($parsedBody as $patch) {
            if ($patch->getOp() !== Patch::OP_REPLACE) {
                throw new HttpNotImplementedException($request, 'Operation ' . $patch->getOp() . ' is not supported');
            }

            try {
                $survey->set($patch->getPath(), $patch->getValue());
            } catch (\RuntimeException $e) {
                throw new HttpNotImplementedException($request, 'Path ' . $patch->getPath() . ' is not supported');
            }
        }

        $mapper->update($survey);
        $response->getBody()->write($survey->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
    }

}