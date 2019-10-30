<?php
/**
 * Class App
 *
 * @package Core
 */

namespace Core;

use DI\Container;
use Charts;
use Health;
use Surveys;
use Teams;
use Votes;

use PDO;
use PDOException;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Exception\HttpNotFoundException;
use Slim\Factory\AppFactory;
use Throwable;

use Slim\Views\Twig;
use Slim\Views\TwigMiddleware;

/**
 * Class App
 *
 * @package Core
 */
class App
{
    /** @var \Slim\App Instance of the Slim application */
    private $_app;

    /**
     * App constructor
     *
     * @todo Refactor the lambda functions
     */
    public function __construct()
    {
        // Create Container using PHP-DI
        $container = new Container();

        // Set container to create App with on AppFactory
        AppFactory::setContainer($container);
        $app = AppFactory::create();

        $container->set('logger', function($c) {
            $logger = new \Monolog\Logger('my_logger');

            $file_handler = new \Monolog\Handler\StreamHandler(__DIR__ . '/../../../logs/app2.log');
            $logger->pushHandler($file_handler);

            //    $php_console_handler = new \Monolog\Handler\PHPConsoleHandler();
            //    $logger->pushHandler($php_console_handler);

            return $logger;
        });

        /**
         * @param $c
         * @return PDO
         */
        $container->set('db', function ($c) {
            $db['host']   = array_key_exists('RDS_HOSTNAME', $_SERVER)
                ? $_SERVER['RDS_HOSTNAME']
                : '127.0.0.1';
            $db['port'] = array_key_exists('RDS_PORT', $_SERVER)
                ? (int) $_SERVER['RDS_PORT']
                : 3306;

            $db['user']   = array_key_exists('RDS_USERNAME', $_SERVER)
                ? $_SERVER['RDS_USERNAME']
                : 'th_user';
            $db['pass']   = array_key_exists('RDS_PASSWORD', $_SERVER)
                ? $_SERVER['RDS_PASSWORD']
                : 'MySDB4TH';
            $db['dbname'] = 'team_happiness';

            $pdo = new PDO('mysql:host=' . $db['host'] . ';port=' . $db['port'] . ';dbname=' . $db['dbname'],
                $db['user'], $db['pass']);

            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            return $pdo;
        });

        // Add Twig-View Middleware
        $basePath = '/';
        $routeParser = $app->getRouteCollector()->getRouteParser();
        $twig = new Twig('../src/templates'); //, ['cache' => '/tmp' /*'../cache'*/]);
        $twig->addExtension(new \Twig\Extensions\I18nExtension());
        $twigMiddleware = new TwigMiddleware($twig, $routeParser, $basePath); // $container
        $app->add($twigMiddleware);
        $container->set('view', $twig);

        $displayErrorDetails = array_key_exists('DISPLAY_ERROR_DETAILS', $_SERVER)
            ? $_SERVER['DISPLAY_ERROR_DETAILS']
            : Env::isDev();

        // Add error handling middleware
        //        $callableResolver = $app->getCallableResolver();
        //        $responseFactory = $app->getResponseFactory();

        // Define Custom Error Handler
        $customErrorHandler = function (
            ServerRequestInterface $request,
            Throwable $exception,
            bool $displayErrorDetails,
            bool $logErrors,
            bool $logErrorDetails
        ) use ($app) {
            switch (true) {
                case is_a($exception, PDOException::class):
                    $payload = ['error' => 'Database error'];
                    $code = 500;
                    break;

                case is_a($exception, \Core\Exception::class):
//                case is_a($exception, \Core\Exception\BadRequest::class):
//                case is_a($exception, \Core\Exception\NotImplemented::class):
//                case is_a($exception, \Core\Exception\Range::class):
//                case is_a($exception, \Core\Exception\NotFound::class):
//                case is_a($exception, \Core\Exception\Conflict::class):
                case is_a($exception, HttpNotFoundException::class):
                case is_a($exception, HttpInternalServerErrorException::class):
                case is_a($exception, HttpMethodNotAllowedException::class):
                    $payload = ['error' => $exception->getMessage()];
                    $code = $exception->getCode();
                    break;

                default:
                    $payload = ['error' => get_class($exception) . ': Internal Server Error'];
                    $code = 500;
            }

            if ($logErrors || $logErrorDetails) {
                $app->getContainer()->get('logger')->error(
                    $payload['error']
                    . '.' . get_class($exception)
                    . ': ' . $exception->getMessage());
            }

            if ($displayErrorDetails && Env::isDev()) {
                $payload['backtrace'] = $exception->getTrace();
                $payload['file'] = $exception->getFile();
            }

            $response = $app->getResponseFactory()->createResponse();
            $response->getBody()->write(
                json_encode($payload, JSON_UNESCAPED_UNICODE)
            );

            return $response->withStatus($code)
                ->withHeader('Content-Type', 'application/json');
        };

        // Add Error Middleware
        $errorMiddleware = $app->addErrorMiddleware(true, true, true);
        $errorMiddleware->setDefaultErrorHandler($customErrorHandler);

        $app->add($errorMiddleware);

        //--- Set localization
        //$this->_setLocalization($app);

        $this->_setRoutes($app);

        $this->_app = $app;

    }

    /**
     * Set Localization
     *
     * @param \Slim\App $app
     */
    private function _setLocalization(\Slim\App $app): void
    {
        // $_SERVER['HTTP_ACCEPT_LANGUAGE'].; //"en-US,en;q=0.9,fr;q=0.8"

        //$locale = Locale::acceptFromHttp($_SERVER['HTTP_ACCEPT_LANGUAGE']);
        //$locale = locale_accept_from_http($_SERVER['HTTP_ACCEPT_LANGUAGE']);
        //HTTP_ACCEPT_LANGUAGE
        $locale = 'fr_FR';
        //$locale = 'fr_FR.UTF-8';
        //$locale = 'fr';
        //$locale = 'fr';
        //if (isset($_GET["locale"])) $locale = $_GET["locale"];

        $domain = 'happiness';

        $results = putenv("LC_ALL=$locale");
        if (!$results) {
            exit ('putenv failed');
        }

        // http://msdn.microsoft.com/en-us/library/39cwe7zf%28v=vs.100%29.aspx
        //$results = setlocale(LC_ALL, $locale);
        $results = setlocale(LC_ALL, 'fr_FR');
        if (!$results) {
            exit ('setlocale failed: locale function is not available on this platform, or the given local does not exist in this environment');
        }

        $results = bindtextdomain($domain, realpath(__DIR__ . '/../src/locale'));
        echo 'new text domain is set: ' . $results. "\n";

        $results = textdomain($domain);
        echo 'current message domain is set: ' . $results. "\n";
    }

    /**
     * Add the routes to the service
     *
     * @param \Slim\App $app
     */
    private function _setRoutes(\Slim\App $app): void
    {
        //### Add route callbacks
        //- Root/Core
        /* @uses \Health\Controller::home() */
        $app->get('/', Health\Controller::class . ':home');
        /* @uses \Health\Controller::health() */
        $app->get('/health', Health\Controller::class . ':health');

        //- Chart
        /* @uses \Charts\Controller::draw() */
        $app->get('/teams/{team_id}/chart', Charts\Controller::class . ':draw');

        //- Surveys
        /* @uses \Surveys\Controller::getAll() */
        $app->get('/teams/{team_id}/surveys', Surveys\Controller::class . ':getAll');
        /* @uses \Surveys\Controller::create() */
        $app->post('/teams/{team_id}/surveys', Surveys\Controller::class . ':create');
        /* @uses \Surveys\Controller::update() */
        $app->patch('/surveys/{survey_uuid}', Surveys\Controller::class . ':update');
        /* @uses \Surveys\Controller::update() */
        $app->delete('/surveys/{survey_uuid}', Surveys\Controller::class . ':delete');

        //- Votes
        /* @uses \Votes\Controller::form() */
        $app->get('/surveys/{survey_uuid}/votes', Votes\Controller::class . ':form');
        /* @uses \Votes\Controller::post() */
        $app->post('/surveys/{survey_uuid}/votes', Votes\Controller::class . ':post');
        /* @uses \Votes\Controller::post() */
        $app->delete('/surveys/{survey_uuid}/votes', Votes\Controller::class . ':deleteAll');
        /* @uses \Votes\Controller::count() */
        $app->get('/surveys/{survey_uuid}/votes/count', Votes\Controller::class . ':count');

        //- Teams
        /* @uses \Teams\Controller::getAll() */
        $app->get('/teams', Teams\Controller::class . ':getAll');
        /* @uses \Teams\Controller::getOne() */
        $app->get('/teams/{team_id}', Teams\Controller::class . ':getOne');
        /* @uses \Teams\Controller::create() */
        $app->post('/teams', Teams\Controller::class . ':create');
        /* @uses \Teams\Controller::delete() */
        $app->delete('/teams/{team_id}', Teams\Controller::class . ':delete');
    }

    /**
     * Get an instance of the application.
     *
     * @return \Slim\App
     */
    public function get(): \Slim\App
    {
        return $this->_app;
    }

}