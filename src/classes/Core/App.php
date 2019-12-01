<?php
/**
 * Class App
 *
 * @package Core
 * @OA\Info(title="Team Happiness", version="0.9")
 */

namespace Core;

use Slim\Middleware\ContentLengthMiddleware;
use Slim\Routing\RouteCollectorProxy;
use DI\Container;
use Charts;
use Health;
use Surveys;
use Teams;
use Votes;
use Users;

use PDO;
use PDOException;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Exception\HttpNotFoundException;
use Slim\Factory\AppFactory;
use Throwable;

use Slim\Views\Twig;
use Slim\Views\TwigMiddleware;

use Tuupola\Middleware\JwtAuthentication;
//use Tuupola\Middleware\HttpBasicAuthentication;
//use Tuupola\Middleware\HttpBasicAuthentication\PdoAuthenticator;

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

        $container->set('db', Env::getDb());

        $container->set('resourceFactory', function($container) {
            return new \Auth\ResouceFactory($container->get(‘db’));
        });

//        $container[‘myController’] = function($c) {
//            return new MyController($c->get(‘db’));
//        };

        // Add Twig-View Middleware
        $basePath = '/';
        $routeParser = $app->getRouteCollector()->getRouteParser();
        $twig = new Twig('../src/templates'); //, ['cache' => '/tmp' /*'../cache'*/]);
        $twig->addExtension(new \Twig\Extensions\I18nExtension());
        $twigMiddleware = new TwigMiddleware($twig, $routeParser, $basePath); // $container
        $app->add($twigMiddleware);
        $twig->addExtension(new AppTwigExtension());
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

                case is_a($exception, Exception::class):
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
                $payload['line'] = $exception->getLine();
                $payload['message'] = $exception->getMessage();
            }

            $response = $app->getResponseFactory()->createResponse();

            if (strpos($request->getUri()->getPath(), '/views') === 0) {
                //--- a Web View/HTML

                $app->getContainer()->get('view')->render($response, 'error.html', [
                    'page_title'      => 'Error',
                    'error'           => $payload,
                    'code'            => $code
                ]);

                return $response->withStatus($code);
            }

            //--- Not a Web View/HTML => Default to JSON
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



        $this->_setRoutes($app);


        $app->add(new \Auth\AclMiddleware);
        $app->add(new \Core\ResourcesMiddleware($container));

        $logger = new \Monolog\Logger("jwt");
        $rotating = new \Monolog\Handler\RotatingFileHandler(__DIR__ . '/../../../logs/jwt.log', 0, \Monolog\Logger::DEBUG);
        $logger->pushHandler($rotating);

        $app->add(new JwtAuthentication([
            'secret' => Env::getJwtSecret(),
            'path' => ['/api', '/views', '/teams'],
            'ignore' => ['/api/users/auth', '/views/users/auth', '/views/surveys/'],
            'logger' => $logger,
            'error' => function ($response, $arguments) use ($app) {
//                if ($arguments['message'] === 'Token not found.') {
                    $routeParser = $app->getRouteCollector()->getRouteParser();
                    $loginUrl = $routeParser->urlFor('users.login', [], ['back_uri' => $arguments['uri']]);

                    return $response
                        ->withHeader('Location', $loginUrl)
                        ->withStatus(302);
//                } else {
//                    $app->getContainer()->get('view')->render($response, 'errors.401.html', [
//                        'page_title' => _('Authentication'),
//                        'message' => Env::isDev() ? $arguments['message'] : null
//                    ]);
//                    return $response;
//                }
            }
        ]));

        //--- Set localization
        $this->_setLocalization($app);


        $contentLengthMiddleware = new ContentLengthMiddleware();
        $app->add($contentLengthMiddleware);


// The RoutingMiddleware should be added after our CORS middleware so routing is performed first
        $app->addRoutingMiddleware();

        $app->add(new \Tuupola\Middleware\ServerTimingMiddleware);


        $this->_app = $app;

    }

    /**
     * Set Localization
     *
     * @param \Slim\App $app
     *
     * @throws Exception\Runtime
     *
     * @todo Enable localization on Web Views only
     */
    private function _setLocalization(\Slim\App $app): void
    {
        if (!array_key_exists('HTTP_ACCEPT_LANGUAGE', $_SERVER)) {
            //--- Most likely coming from POSTMAN of XHR: don't need any translations
            return;
        }

        $locale = $_SERVER['HTTP_ACCEPT_LANGUAGE'];
        $locales = Locale::parseHttpAcceptLanguage($locale);

        Locale::setLocale($locales);
    }

    /**
     * Add the routes to the service
     *
     * @param \Slim\App $app
     */
    private function _setRoutes(\Slim\App $app): void
    {
        $app->group('/views', function (RouteCollectorProxy $group) {
            //- Teams
            /* @uses \Surveys\ViewsController::form() */
            $group->get('/teams/{team_id}/surveys', Surveys\ViewsController::class . ':form')
                ->setArgument('permission', 'teams.canCreateSurveys');

            //- Votes
            /* @uses \Votes\Controller::form() */
            $group->get('/surveys/{survey_uuid}/votes', Votes\ViewsController::class . ':form');

            //- Users
            /* @uses \Users\ViewsController::auth() */
            $group->get('/users/auth', Users\ViewsController::class . ':auth')->setName('users.login');
            //- Users
            /* @uses \Users\ViewsController::check() */
            $group->get('/users/check', Users\ViewsController::class . ':check');
        });


        $app->group('/api', function (RouteCollectorProxy $group) {
            //- Users
            /* @uses \Users\ApiController::auth() */
            $group->post('/users/auth', Users\ApiController::class . ':auth');
        });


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
        /* @uses \Votes\Controller::post() */
        $app->post('/surveys/{survey_uuid}/votes', Votes\Controller::class . ':post');
        /* @uses \Votes\Controller::post() */
        $app->delete('/surveys/{survey_uuid}/votes', Votes\Controller::class . ':deleteAll');
        /* @uses \Votes\Controller::count() */
        $app->get('/surveys/{survey_uuid}/votes/count', Votes\Controller::class . ':count');

        $app->group('/api', function (RouteCollectorProxy $group) {
            //- Teams
            /* @uses \Teams\Controller::getAll() */
            $group->get('/teams', Teams\Controller::class . ':getAll')
                ->setArgument('permission', 'teams.canReadAny');
            /* @uses \Teams\Controller::getOne() */
            $group->get('/teams/{team_id}', Teams\Controller::class . ':getOne')
                ->setArgument('permission', 'teams.canReadOwn');
            /* @uses \Teams\Controller::create() */
            $group->post('/teams', Teams\Controller::class . ':create')
                ->setArgument('permission', 'teams.canCreate');
            /* @uses \Teams\Controller::delete() */
            $group->delete('/teams/{team_id}', Teams\Controller::class . ':delete')
                ->setArgument('permission', 'teams.canDeleteOwn');
        });

//        $app->add(new \Auth\AclCheckMiddleware);
//        ->addMiddleware(\Core\AclCheckMiddleware::class)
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