<?php
/**
 * Class Controller
 *
 * @package Votes
 */

namespace Votes;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use \Slim\Exception\HttpNotFoundException;
use \Slim\Exception\HttpBadRequestException;

/**
 * Class Controller
 *
 * @package Votes
 */
class Controller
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
     */
    public static function post(Request $request, Response $response, array $args) {
        global $container;

        $survey = self::_getSurveyByUuid($request, $args);
        if ($survey->getIsClosed()) {
            // @todo valid_from / valid_to not taken yet
            // 405 Method Not Allowed
            $container['logger']($container)->addError("POST vote for survey #{$args['survey_uuid']} is closed");
            throw new \RuntimeException("Survey is closed", 405);
        }

        try {
            $vote = new Entity(['survey_id'     => $survey->getSurveyId()] + $request->getQueryParams());

            $mapper = new Mapper($container['db']($container));
            $newVote = $mapper->save($vote);
        } catch (\Exception $e) {
            $container['logger']($container)->addError($e->getMessage());
            throw new HttpBadRequestException($request, 'Vote cannot be inserted');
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
    public static function count(Request $request, Response $response, array $args)
    {
        global $container;

        $survey = self::_getSurveyByUuid($request, $args);

        try {
            $mapper = new Mapper($container['db']($container));
            $count = $mapper->getCountBySurveyId($survey->getSurveyId());
        } catch (\Exception $e) {
            $container['logger']($container)->addError($e->getMessage());
            throw new HttpBadRequestException($request, 'Count Votes cannot be fetched');
        }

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
    private static function _getSurveyByUuid(Request $request, $args)
    {
        if (!array_key_exists('survey_uuid', $args)) {
            throw new HttpBadRequestException($request, 'Missing survey_uuid in path');
        }

        global $container;

        $survey_uuid = $args['survey_uuid'];

        try {
            $mapper = new \Surveys\Mapper($container['db']($container));
            $survey = $mapper->getByUuid($survey_uuid);
        } catch (\Exception $e) {
            $container['logger']($container)->addError("POST vote for survey #$survey_uuid does not exist");
            throw new HttpNotFoundException($request, "Survey does not exist");
        }

        return $survey;
    }

}
