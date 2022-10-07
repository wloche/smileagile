<?php
/**
 * Class Controller
 *
 * @package Votes
 */

namespace Votes;

use Core\Exception\Conflict;
use Core\Exception\NotFound;
use Core\Exception\Range;
use Core\Exception\Runtime;
use Fig\Http\Message\StatusCodeInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use \Slim\Exception\HttpBadRequestException;

/**
 * Class Controller
 *
 * @package Votes
 */
class Controller extends \Core\Controller
{
    /**
     * Create a Vote on a given survey_uuid
     *
     * @uses Votes::getSurveyByUuid()
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict Survey is closed
     * @throws Runtime  Missing {survey_id} in the path
     * @throws NotFound Survey does not exist
     * @throws Range    Vote cannot be inserted
     */
    public function post(Request $request, Response $response, array $args): Response
    {
        $survey = Votes::getSurveyByUuid($this, $args);
        if ($survey->getIsClosed()) {
            // @todo valid_from / valid_to not taken yet
            // 405 Method Not Allowed
            $this->getModule('logger')->addError("POST vote for survey #{$args['survey_uuid']} is closed");
            throw new Conflict('Survey is closed');
        }

        try {
            /* @var $parsedBody \Core\Patches */
            $parsedBody = \Core\Request::getParsedBody($request);
            $vote = new Entity(['survey_id'     => $survey->getSurveyId()] + $parsedBody);

            $mapper = new Mapper($this->getModule('db'));
            $newVote = $mapper->save($vote);
        } catch (\OutOfBoundsException $e) {
            $this->getModule('logger')->addError($e->getMessage());
            throw new Range('Vote cannot be inserted: ' . $e->getMessage());
        } catch (\Exception $e) {
            $this->getModule('logger')->addError($e->getMessage());
            throw new Range('Vote cannot be inserted');
        }

        $nbVotes = 0;
        try {
            $nbVotes = $mapper->getCountBySurveyId($survey->getSurveyId());
        } catch (\Exception $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
        }

        $response->getBody()->write($newVote->toJson());

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('X-Total-Count', $nbVotes)
            ->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * Update a Vote on a given survey_uuid and an undo_token
     *
     * @uses Votes::getSurveyByUuid()
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict Survey is closed
     * @throws Runtime  Missing {survey_id} in the path
     * @throws NotFound Survey does not exist
     * @throws Range    Vote cannot be inserted
     */
    public function put(Request $request, Response $response, array $args): Response
    {
        $survey = Votes::getSurveyByUuid($this, $args);
        if ($survey->getIsClosed()) {
            // @todo valid_from / valid_to not taken yet
            // 405 Method Not Allowed
            $this->getModule('logger')->addError("PUT vote for survey #{$args['survey_uuid']} is closed");
            throw new Conflict('Survey is closed');
        }

        if (!array_key_exists('undo_token', $args)) {
            throw new Runtime('Missing undo_token in path');
        }

        try {
            /* @var $parsedBody \Core\Patches */
            $parsedBody = \Core\Request::getParsedBody($request);
            $vote = new Entity(
                [
                    'survey_id'  => $survey->getSurveyId(),
                    'undo_token' => $args['undo_token']
                ]
                + $parsedBody
            );

            $mapper = new Mapper($this->getModule('db'));
            $newVote = $mapper->update($vote);
        } catch (\Exception $e) {
            $this->getModule('logger')->addError($e->getMessage());
            throw new Range('Vote cannot be updated: ' . $e->getMessage());
        }

        $nbVotes = 0;
        try {
            $nbVotes = $mapper->getCountBySurveyId($survey->getSurveyId());
        } catch (\Exception $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
        }

        $response->getBody()->write($newVote->toJson());

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('X-Total-Count', $nbVotes)
            ->withStatus(200);
    }

    /**
     * Count on Vote for a given survey_uuid
     *
     * @uses Votes::getSurveyByUuid()
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Runtime  Missing {survey_id} in the path
     * @throws NotFound Survey does not exist
     */
    public function count(Request $request, Response $response, array $args)
    {
        $survey = Votes::getSurveyByUuid($this, $args);
        $this->getModule('logger')->addInfo("COUNT votes #{$args['survey_uuid']}");

        $mapper = new Mapper($this->getModule('db'));
        $count = $mapper->getCountBySurveyId($survey->getSurveyId());

        $response->getBody()->write(json_encode(['count' => $count]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Delete any votes on an open survey
     *
     * @uses Votes::getSurveyByUuid()
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict
     * @throws Runtime  Missing {survey_id} in the path
     * @throws NotFound Survey does not exist
     */
    public function deleteAll(Request $request, Response $response, array $args): Response
    {
        $survey = Votes::getSurveyByUuid($this, $args);
        $this->getModule('logger')->addInfo("DELETE votes #{$args['survey_uuid']}");

        $mapper = new Mapper($this->getModule('db'));
        $mapper->deleteBySurveyId($survey);

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

}
