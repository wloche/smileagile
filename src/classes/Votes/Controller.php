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
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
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
        $survey = $this->_getSurveyByUuid($request, $args);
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

        $response->getBody()->write($newVote->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
    }

    /**
     * Show the webview to Vote on a given survey_uuid
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict Survey is closed
     * @throws NotFound Survey does not exist
     * @throws Runtime  Missing {survey_id} in the path
     *
     * @todo Put votes_happy and votes_unhappy as constants
     */
    public function form(Request $request, Response $response, array $args): Response
    {
        $survey = $this->_getSurveyByUuid($request, $args);
        if ($survey->getIsClosed()) {
            // @todo valid_from / valid_to not taken yet
            // 405 Method Not Allowed
            $this->getModule('logger')->addError("POST vote for survey #{$args['survey_uuid']} is closed");
            throw new Conflict('Survey is closed');
        }

        $this->getModule('view')->render($response, 'vote.html', [
            'votes_happy' => new \ArrayObject([
                ['value' => 5, 'label' => 'Extremely Happy'],
                ['value' => 4, 'label' => 'Very Happy'],
                ['value' => 3, 'label' => 'Happy'],
            ]),
            'votes_unhappy' => new \ArrayObject([
                ['value' => 2, 'label' => 'Unhappy'],
                ['value' => 1, 'label' => 'Very Unhappy'],
                ['value' => 0, 'label' => 'Extremely Unhappy'],
            ]),
            'page_title' => $survey->getName(),
            'survey' => $survey,
            'service_name' => \Core\Env::getName(),
            'service_version' => \Core\Env::getVersion()
        ]);

        return $response;
    }

    /**
     * Count on Vote for a given survey_uuid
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
        $survey = $this->_getSurveyByUuid($request, $args);
        $this->getModule('logger')->addInfo("COUNT votes #{$args['survey_uuid']}");

        $mapper = new Mapper($this->getModule('db'));
        $count = $mapper->getCountBySurveyId($survey->getSurveyId());

        $response->getBody()->write(json_encode(['count' => $count]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Delete any votes on an open survey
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
        $survey = $this->_getSurveyByUuid($request, $args);
        $this->getModule('logger')->addInfo("DELETE votes #{$args['survey_uuid']}");

        $mapper = new Mapper($this->getModule('db'));
        $mapper->deleteBySurveyId($survey);

        return $response->withStatus(204);
    }

    /**
     * Get a Survey given its UUID
     *
     * @param Request $request
     * @param array   $args
     *
     * @return \Surveys\Entity
     *
     * @throws Runtime
     * @throws NotFound
     */
    private function _getSurveyByUuid(Request $request, $args): \Surveys\Entity
    {
        if (!array_key_exists('survey_uuid', $args)) {
            throw new Runtime('Missing survey_uuid in path');
        }

        $survey_uuid = $args['survey_uuid'];

        try {
            $mapper = new \Surveys\Mapper($this->getModule('db'));
            $survey = $mapper->getByUuid($survey_uuid);
        } catch (NotFound $e) {
            $this->getModule('logger')->addError("POST vote for survey #$survey_uuid does not exist");
            throw new NotFound('Survey does not exist');
        }

        return $survey;
    }

}
