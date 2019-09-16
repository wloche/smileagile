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
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use \Slim\Exception\HttpNotFoundException;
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
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     *
     * @return Response
     *
     * @throws HttpBadRequestException
     * @throws HttpNotFoundException
     * @throws Conflict
     */
    public function post(Request $request, Response $response, array $args)
    {
        $survey = $this->_getSurveyByUuid($request, $args);
        if ($survey->getIsClosed()) {
            // @todo valid_from / valid_to not taken yet
            // 405 Method Not Allowed
            $this->getModule('logger')->addError("POST vote for survey #{$args['survey_uuid']} is closed");
            throw new Conflict("Survey is closed");
        }

        try {
            $vote = new Entity(['survey_id'     => $survey->getSurveyId()] + $request->getQueryParams());

            $mapper = new Mapper($this->getModule('db'));
            $newVote = $mapper->save($vote);
        } catch (\OutOfBoundsException $e) {
            $this->getModule('logger')->addError($e->getMessage());
            throw new Range('Vote cannot be inserted: ' . $e->getMessage());
        } catch (\Exception $e) {
            $this->getModule('logger')->addError($e->getMessage());
            throw new Range('Vote cannot be inserted');
        }

        $response->getBody()->write($newVote->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
    }

    /**
     * Count on Vote for a given survey_uuid
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     *
     * @return Response
     *
     * @throws HttpBadRequestException
     * @throws HttpNotFoundException
     */
    public function count(Request $request, Response $response, array $args)
    {
        $survey = $this->_getSurveyByUuid($request, $args);

        $mapper = new Mapper($this->getModule('db'));
        $count = $mapper->getCountBySurveyId($survey->getSurveyId());

        $response->getBody()->write(json_encode(['count' => $count]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Get a Survey given its UUID
     *
     * @param Request $request
     * @param array   $args
     *
     * @return \Surveys\Entity
     *
     * @throws HttpBadRequestException
     * @throws HttpNotFoundException
     */
    private function _getSurveyByUuid(Request $request, $args)
    {
        if (!array_key_exists('survey_uuid', $args)) {
            throw new HttpBadRequestException($request, 'Missing survey_uuid in path');
        }

        $survey_uuid = $args['survey_uuid'];

        try {
            $mapper = new \Surveys\Mapper($this->getModule('db'));
            $survey = $mapper->getByUuid($survey_uuid);
        } catch (NotFound $e) {
            $this->getModule('logger')->addError("POST vote for survey #$survey_uuid does not exist");
            throw new HttpNotFoundException($request, "Survey does not exist");
        }

        return $survey;
    }

}
