<?php
namespace Votes;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class Controller
{
    public static function post(Request $request, Response $response, array $args) {
        global $container;
        $survey_uuid = $args['survey_uuid'];

        $container['logger']($container)->addInfo("POST vote for survey #$survey_uuid");

        try {
            $mapper = new \Surveys\Mapper($container['db']($container));
            $survey = $mapper->getByUuid($survey_uuid);
        } catch (\Exception $e) {
            $container['logger']($container)->addError("POST vote for survey #$survey_uuid does not exist");
            throw new \Slim\Exception\HttpNotFoundException($request, "Survey does not exist");
        }

        if ($survey->getIsClosed()) {
            // @todo valid_from / valid_to not taken yet
            // 405 Method Not Allowed
            $container['logger']($container)->addError("POST vote for survey #$survey_uuid is closedsafa");
            throw new \RuntimeException("Survey is closed", 405);
        }

        try {
            $vote = new Entity(['survey_id'     => $survey->getSurveyId()] + $request->getQueryParams());

            $mapper = new Mapper($container['db']($container));
            $newVote = $mapper->save($vote);
        } catch (\Exception $e) {
            $container['logger']($container)->addError($e->getMessage());
            throw new \Slim\Exception\HttpBadRequestException($request, 'Vote cannot be inserted');
        }

        $response->getBody()->write($newVote->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
    }
}