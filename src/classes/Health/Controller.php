<?php
/**
 * Class Controller
 *
 * @package Health
 */

namespace Health;

use PDOException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Core\Env as Env;

/**
 * Class Controller
 *
 * @package Health
 */
class Controller
{

    /**
     * Home of the service
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     */
    public static function home(Request $request, Response $response, array $args) {
        global $container;
        $container['logger']($container)->addInfo('/Root');;
        $response->getBody()->write('Team happiness is happening :)');
        return $response;
    }

    /**
     * Return service health status
     *
     * - app
     * -- message: Application is running, version Env::getVersion()
     * -- success: true
     * - database
     * -- message: string
     * -- success: boolean
     *
     * @uses Env::getVersion()
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     */
    public static function health(Request $request, Response $response, array $args) {
        global $container;

        /* @var $container['db'] PDO */
        //$container['db']($container)->commit();

        try {
            $mapper = new Mapper($container['db']($container));

            if ($mapper->check()) {
                $dbHealth = [
                    'status' => true,
                    'message' => 'Database is connected'
                ];
            } else {
                $dbHealth = [
                    'status' => false,
                    'message' => $mapper->getError()->getCode() . ': ' . $mapper->getError()->getMessage()
                ];
            }

        } catch (\PDOException $e) {
            $dbHealth = [
                'status' => false,
                'message' => $e->getCode() . ': ' . $e->getMessage()
            ];
        }

        $health = [
            'app' => [
                'message' => 'Application is running, version ' . Env::getVersion(),
                'success' => true
            ],
            'database' => [
                'message' => $dbHealth['message'],
                'success' => $dbHealth['status']
            ]
        ];
        $response->getBody()->write(json_encode($health));
        return $response->withHeader('Content-Type', 'application/json');
    }

}
