<?php
/**
 * Class Controller
 *
 * @package Teams
 */

namespace Teams;

use Core\Exception\NotFound;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpInternalServerErrorException;

/**
 * Class Controller
 *
 * @package Teams
 */
class Controller extends \Core\Controller
{

    /**
     * Get all Teams
     *
     * @param Request $request
     * @param Response $response
     *
     * @return Response
     */
    public function getAll(Request $request, Response $response)
    {
        $this->getModule('logger')->addInfo('GET teams');

        $mapper = new Mapper($this->getModule('db'));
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
     *
     * @throws NotFound
     */
    public function getOne(Request $request, Response $response, array $args)
    {
        $team_id = (int) $args['team_id'];
        $this->getModule('logger')->addInfo("GET team #$team_id");

        $mapper = new Mapper($this->getModule('db'));
        $team = $mapper->getById($team_id);

        //$response->withAddedHeader('Content-Type', 'application/json; charset=utf-8');
        $response->getBody()->write($team->toJson());

        return $response->withHeader('Content-Type', 'application/json');
    }

}