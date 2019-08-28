<?php
/**
 * Class Controller
 *
 * @package Teams
 */

namespace Teams;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class Controller
 *
 * @package Teams
 */
class Controller
{

    /**
     * Get all Teams
     *
     * @param Request $request
     * @param Response $response
     *
     * @return Response
     */
    public static function getAll(Request $request, Response $response) {
        global $container;
        $container['logger']($container)->addInfo('GET teams');;
        //$this->logger->addInfo('GET surveys');

        $mapper = new Mapper($container['db']($container));
        $teams = $mapper->get();

        $res = [];
        /* @var $team Entity */
        foreach ($teams as $team) {
            $res[] = $team->toArray();
        }
        $response->getBody()->write(json_encode($res));

        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Get one Team
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public static function getOne(Request $request, Response $response, array $args) {

        $team_id = (int) $args['team_id'];

        global $container;
        $container['logger']($container)->addInfo("GET team #$team_id");;
        //$this->logger->addInfo('GET surveys');

        $mapper = new Mapper($container['db']($container));
        $team = $mapper->getById($team_id);

        $response->withAddedHeader('Content-Type', 'application/json; charset=utf-8');
        $response->getBody()->write($team->toJson());

        return $response->withHeader('Content-Type', 'application/json');
    }

}