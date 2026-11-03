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
use Fig\Http\Message\StatusCodeInterface;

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

        //--- Where the new teams' pictures go: S3 (production, its bucket configured), or the local folder
        $bucket = \Teams\Pictures\Storages::bucket();
        $message['team_pictures'] = $bucket !== null ? 's3://' . $bucket . '/' . \Teams\Pictures\S3Storage::PREFIX : 'local';

        $response->getBody()->write(json_encode($message));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Return service health status
     *
     * HTTP 200, or 503 when the database cannot be reached (the body is the same, see `database.success`)
     *
     * - app
     * -- name: 'Team Happiness Service'
     * -- message: Application is running, @see version Env::getVersion()
     * -- success: true
     * - database
     * -- message: string
     * -- success: boolean
     * -- version: int
     * - environment
     * -- type: @see Env::isDev(), Env::isUat(), Env::isProd()
     * -- up_time: string f.e. "up 34 minutes"
     * -- is_under_maintenance: boolean|null (unknown: the database cannot be read) @see Settings::isUnderMaintenance()
     * -- maintenance_reason: "origin_secret_missing" (forced, @see Settings::isOriginSecretMissing()), "setting", or null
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
                    'message' => 'Database is connected',
                    'version' => (Settings::getInstance())->database->version,
                    'success' => true
                ];
            } else {
                $dbHealth = [
                    'message' => $mapper->getError()->getCode() . ': Cannot connect to DataBase',
                    'success' => false
                ];
                trigger_error($mapper->getError()->getMessage(), E_USER_WARNING);
                $this->getModule('logger')->error(__METHOD__ . '():' . $mapper->getError()->getMessage());
            }

        } catch (\Exception $e) {
            $dbHealth = [
                'message' => $e->getCode() . ': Cannot connect to DataBase',
                'success' => false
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
            'database' => $dbHealth,
            'environment' => [
                'type' => Env::isDev()
                    ? 'DEV'
                    : (Env::isUat() ? 'UAT' : 'PROD'),
                'up_time'              => self::_getUpTime(),
                'is_under_maintenance' => self::_orNull(static fn () => Settings::isUnderMaintenance()),
                'maintenance_reason'   => Settings::isOriginSecretMissing()
                    ? 'origin_secret_missing'
                    : (self::_orNull(static fn () => Settings::isUnderMaintenance()) ? 'setting' : null)
            ]
        ];
        $response->getBody()->write(json_encode($health));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(self::_getStatusCode($dbHealth));
    }

    /**
     * HTTP status of /health: the service is unavailable when the database cannot be reached
     *
     * @param array $dbHealth Has a 'success' boolean
     *
     * @return int 200 or 503
     */
    private static function _getStatusCode(array $dbHealth): int
    {
        return $dbHealth['success']
            ? StatusCodeInterface::STATUS_OK
            : StatusCodeInterface::STATUS_SERVICE_UNAVAILABLE;
    }

    /**
     * Value of a setting stored in the database, or `null` (unknown) when it cannot be read
     *
     * /health must answer even when the database is down: the setting is loaded lazily, with the `db` service
     *
     * @param callable $read
     *
     * @return bool|null
     */
    private static function _orNull(callable $read): ?bool
    {
        try {
            return $read();
        } catch (\Throwable $e) {
            return null;
        }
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
