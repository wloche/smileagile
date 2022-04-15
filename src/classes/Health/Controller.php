<?php
/**
 * Class Controller
 *
 * @package Health
 */

namespace Health;

use Core\Settings;
use PDOException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Core\Env;

/**
 * Class Controller
 *
 * @package Health
 */
class Controller extends \Core\Controller
{

    /**
     * Home of the service
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function home(Request $request, Response $response, array $args)
    {
        $message = [ 'service_name' => Env::getName() ];

        $response->getBody()->write(json_encode($message));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Info
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function info(Request $request, Response $response, array $args)
    {
        $message = [
            'user' =>  get_current_user(),
            'path' => __DIR__,
            'root' => glob('/*')
        ];

        $commonFolder = Env::getCommonFolder();

        if (is_dir('/smileagilefiles')) {
            $message[$commonFolder] = glob($commonFolder . '*');
        } else {
            $message[$commonFolder] = '! not existent !';
        }

        $response->getBody()->write(json_encode($message));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Return service health status
     *
     * - app
     * -- name: 'Team Happiness Service'
     * -- message: Application is running, @see version Env::getVersion()
     * -- success: true
     * - database
     * -- message: string
     * -- success: boolean
     * - environment
     * -- type: @see Env::isDev(), Env::isUat(), Env::isProd()
     * -- up_time: string f.e. "up 34 minutes"
     * -- is_under_maintenance: boolean @see Settings::isUnderMaintenance()
     *
     * @uses Env::getVersion()
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function health(Request $request, Response $response, array $args)
    {
        try {
            $db = \Core\Env::getDb();

            $mapper = new Mapper($this->getModule('db'));

            if ($mapper->check()) {
                $dbHealth = [
                    'status' => true,
                    'message' => 'Database is connected'
                ];
            } else {
                $dbHealth = [
                    'status' => false,
                    'message' => $mapper->getError()->getCode() . ': Cannot connect to DataBase'
                ];
                trigger_error($mapper->getError()->getMessage(), E_USER_WARNING);
                $this->getModule('logger')->error(__METHOD__ . '():' . $mapper->getError()->getMessage());
            }

        } catch (\Exception $e) {
            $dbHealth = [
                'status' => false,
                'message' => $e->getCode() . ': Cannot connect to DataBase'
            ];
            trigger_error($e->getMessage(), E_USER_WARNING);
            $this->getModule('logger')->error(__METHOD__ . '():' . $e->getMessage());
        }

        $health = [
            'app' => [
                'name'    => Env::getName(),
                'version' => Env::getVersion(),
                'message' => 'Application is running, v' . Env::getVersion(),
                'success' => true
            ],
            'database' => [
                'message' => $dbHealth['message'],
                'success' => $dbHealth['status']
            ],
            'environment' => [
                'type' => Env::isDev()
                    ? 'DEV'
                    : (Env::isUat() ? 'UAT' : 'PROD'),
                'up_time'              => self::_getUpTime(),
                'is_under_maintenance' => Settings::isUnderMaintenance()
            ]
        ];
        $response->getBody()->write(json_encode($health));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Return the uptime in pretty and TS format
     *
     * @return string
     */
    private static function _getUpTime(): string
    {
        return trim(shell_exec('uptime'));
    }

}
