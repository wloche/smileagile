<?php
namespace Surveys;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;

class Controller
{
    public static function getAll(Request $request, Response $response, array $args) {
        global $container;
        $team_id = (int) $args['team_id'];

        $container['logger']($container)->addInfo("GET surveys for team #$team_id");
        //$this->logger->addInfo('GET surveys');

        try {
            $mapper = new \Teams\Mapper($container['db']($container));
            $team = $mapper->getById($team_id);
        } catch (RuntimeException $e) {
            $container['logger']($container)->addError("GET team #$team_id: team does not exist");
            throw new \Slim\Exception\HttpNotFoundException($request, "Team does not exist");
        }

        $mapper = new Mapper($container['db']($container));
        $surveys = $mapper->getByTeamId($team_id);

//    $response->header('Content-Type', 'application/json; charset=utf-8');

        $res = [];
        /* @var $survey Entity */
        foreach ($surveys as $survey) {
            $res[] = $survey->toArray();
        }
        $response->withHeader('Content-Type', 'application/json; charset=utf-8');
        $response->getBody()->write(json_encode($res));

//    $response = $this->view->render($response, "tickets.phtml", ["tickets" => $tickets, "router" => $this->router]);
        return $response->withHeader('Content-Type', 'application/json');
    }

    public static function create(Request $request, Response $response, array $args) {
        global $container;

        $team_id = (int) $args['team_id'];

        $container['logger']($container)->addInfo("POST team #$team_id a new survey");

        try {
            $mapper = new \Teams\Mapper($container['db']($container));
            $team = $mapper->getById($team_id);
        } catch (RuntimeException $e) {
            $container['logger']($container)->addError("POST team #$team_id a new survey, team does not exist");
            throw new \Slim\Exception\HttpNotFoundException($request, "Team does not exist");
        }

        try {
            $survey = new Entity(['team_id' => $team->getTeamId()] + $request->getQueryParams());

            $mapper = new Mapper($container['db']($container));
            $newSurvey = $mapper->save($survey);
        } catch (\Exception $e) {
            $container['logger']($container)->addError($e->getMessage());
            throw new \Slim\Exception\HttpBadRequestException($request, 'Survey cannot be inserted');
        }

        $response->getBody()->write($newSurvey->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
    }


// https://williamdurand.fr/2014/02/14/please-do-not-patch-like-an-idiot/
//[{ "op": "replace", "path": "/is_closed", "value": 1 }]
//[
//    { "op": "test", "path": "/a/b/c", "value": "foo" },
//    { "op": "remove", "path": "/a/b/c" },
//    { "op": "add", "path": "/a/b/c", "value": [ "foo", "bar" ] },
//    { "op": "replace", "path": "/a/b/c", "value": 42 },
//    { "op": "move", "from": "/a/b/c", "path": "/a/b/d" },
//    { "op": "copy", "from": "/a/b/d", "path": "/a/b/e" }
//]
    public static function update(Request $request, Response $response, array $args) {
        global $container;
        $survey_uuid = $args['survey_uuid'];

        //$body = $request->getParsedBody();

        throw new \Slim\Exception\HttpNotImplementedException($request);
        //$response->getBody()->write($newVote->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
    }

}