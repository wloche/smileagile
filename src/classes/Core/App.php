<?php
/**
 * Class App
 *
 * @package Core
 * @OA\Info(title="Team Happiness", version="0.9")
 */

namespace Core;

use Auth\Acl;
use Slim\Middleware\ContentLengthMiddleware;
use Slim\Routing\RouteCollectorProxy;
use DI\Container;

use Charts;
use Guest;
use Health;
use Surveys;
use Teams;
use Votes;
use Users;

use Psr\Http\Message\ServerRequestInterface;
use Slim\Factory\AppFactory;
use Throwable;

use Slim\Views\Twig;
use Slim\Views\TwigMiddleware;
use Slim\Psr7\Factory\UriFactory;

use Tuupola\Middleware\JwtAuthentication;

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

        $app->add(new \Core\Middleware\Redirect($container));
        $app->add(new \Auth\AclMiddleware($container));
        $app->add(new \Core\ResourcesMiddleware($container));

        $this->_setRoutes($app);

        $logger = new \Monolog\Logger("jwt");
        $rotating = new \Monolog\Handler\RotatingFileHandler(__DIR__ . '/../../../logs/jwt.log', 0, \Monolog\Logger::DEBUG);
        $logger->pushHandler($rotating);

        $app->add(new JwtAuthentication([
            'secure' => true,
            'secret' => Env::getJwtSecret(),
            'relaxed' => Env::getRelaxedHosts(),
            'rules' => [ new \Auth\RequestAclRule() ],
            'error' => function ($response, $arguments) use ($app) {
                $routeParser = $app->getRouteCollector()->getRouteParser();

                $uri = (new UriFactory())->createUri($arguments['uri']);
                $loginUrl = $routeParser->urlFor('users.login', [], ['back_uri' => $uri->getPath()]);

                return $response
                    ->withHeader('Location', $loginUrl)
                    ->withStatus(302);
            }
        ]));

        //--- Set localization
        $this->_setLocalization($app);

        $contentLengthMiddleware = new ContentLengthMiddleware();
        $app->add($contentLengthMiddleware);

        // The RoutingMiddleware should be added after our CORS middleware so routing is performed first
        $app->addRoutingMiddleware();

        // Define Custom Error Handler
        $customErrorHandler = function (
            ServerRequestInterface $request,
            Throwable $exception,
            bool $displayErrorDetails,
            bool $logErrors,
            bool $logErrorDetails
        ) use ($app) {
            return \Core\Error::error($request, $exception, $displayErrorDetails, $logErrors, $logErrorDetails, $app);
        };

        // Add Error Middleware
        $displayErrorDetails = array_key_exists('DISPLAY_ERROR_DETAILS', $_SERVER)
            ? $_SERVER['DISPLAY_ERROR_DETAILS']
            : Env::isDev();

        $errorMiddleware = $app->addErrorMiddleware(true, true, $displayErrorDetails);
        $errorMiddleware->setDefaultErrorHandler($customErrorHandler);

        $app->add($errorMiddleware);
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

        $locale = $_GET['language'] ?? $_SERVER['HTTP_ACCEPT_LANGUAGE'];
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
                ->setArgument('permission', 'teams.surveys.canCreateOwn');
            //- Teams
            /* @uses \Teams\ViewsController::getAll() */
            $group->get('/teams', Teams\ViewsController::class . ':getAll')
                ->setArgument('permission', 'teams.canReadOwn');
            /* @uses \Teams\ViewsController::form() */
            $group->get('/teams/{team_id}', Teams\ViewsController::class . ':form')
                ->setArgument('permission', 'teams.canUpdateOwn');

            //- Votes
            /* @uses \Votes\Controller::form() */
            $group->get('/surveys/{survey_uuid}/votes', Votes\ViewsController::class . ':form')
                ->setArgument('permission', Acl::PRIVILEGE_NONE);

            //- Users
            /* @uses \Users\ViewsController::auth() */
            $group->get('/users/auth', Users\ViewsController::class . ':auth')->setName('users.login');
            /* @uses \Users\ViewsController::signup() */
            $group->get('/users/signup', Users\ViewsController::class . ':signup')
                ->setArgument('permission', Acl::PRIVILEGE_GUEST);
            /* @uses \Users\ViewsController::accountWorkflow() */
            $group->get('/users/account-workflow/{user_uuid}', Users\ViewsController::class . ':accountWorkflow')
                ->setArgument('permission', Acl::PRIVILEGE_GUEST);

            /* @uses \Users\ViewsController::getAll() */
            $group->get('/users', Users\ViewsController::class . ':getAll')
                ->setArgument('permission', 'users.canReadAny');
            /* @uses \Users\ViewsController::update() */
            $group->get('/users/{user_id}', Users\ViewsController::class . ':update')
                ->setArgument('permission', 'users.canUpdateAny');
        });

        $app->group('/api', function (RouteCollectorProxy $group) {
            //- Users
            /* @uses \Users\ApiController::auth() */
            $group->post('/users/auth', Users\ApiController::class . ':auth');
            /* @uses \Users\ApiController::create() */
            $group->post('/users', Users\ApiController::class . ':create');
            /* @uses \Users\ApiController::emailValidation() */
            $group->post('/users/email-validation', Users\ApiController::class . ':emailValidation');

            //- Surveys management (hence based on the team resource to fetch the ownership)
            /* @uses \Surveys\Controller::getAll() */
            $group->get('/teams/{team_id}/surveys', Surveys\Controller::class . ':getAll')
                ->setArgument('permission', 'teams.surveys.canViewOwn');
            /* @uses \Surveys\Controller::create() */
            $group->post('/teams/{team_id}/surveys', Surveys\Controller::class . ':create')
                ->setArgument('permission', 'teams.surveys.canCreateOwn');
            /* @uses \Surveys\Controller::update() */
            $group->patch('/teams/{team_id}/surveys/{survey_uuid}', Surveys\Controller::class . ':update')
                ->setArgument('permission', 'teams.surveys.canUpdateOwn');
            /* @uses \Surveys\Controller::delete() */
            $group->delete('/teams/{team_id}/surveys/{survey_uuid}', Surveys\Controller::class . ':delete')
                ->setArgument('permission', 'teams.surveys.canDeleteOwn');
        });


        //- Root/Core

        /* @uses \Guest\ViewsController::home() */
        $app->get('/', Guest\ViewsController::class . ':home')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

        /* @uses \Health\Controller::health() */
        $app->get('/health', Health\Controller::class . ':health');

        //- Chart
        /* @uses \Charts\Controller::draw() */
        $app->get('/views/teams/{team_id}/chart', Charts\Controller::class . ':draw')
            ->setArgument('permission', 'teams.canReadOwn');

        //- Votes
        /* @uses \Votes\Controller::post() */
        $app->post('/surveys/{survey_uuid}/votes', Votes\Controller::class . ':post');
        /* @uses \Votes\Controller::post() */
        $app->delete('/surveys/{survey_uuid}/votes', Votes\Controller::class . ':deleteAll');
        /* @uses \Votes\Controller::count() */
        $app->get('/surveys/{survey_uuid}/votes/count', Votes\Controller::class . ':count');

        /* @uses \Votes\ViewsController::comments() */
        $app->get('/views/teams/{team_id}/comments', Votes\ViewsController::class . ':comments')
            ->setArgument('permission', 'teams.canReadOwn');

        $app->group('/api', function (RouteCollectorProxy $group) {
            //- Teams
            /* @uses \Teams\ApiController::getAll() */
            $group->get('/teams', Teams\ApiController::class . ':getAll')
                ->setArgument('permission', 'teams.canReadOwn');
            /* @uses \Teams\ApiController::getOne() */
            $group->get('/teams/{team_id}', Teams\ApiController::class . ':getOne')
                ->setArgument('permission', 'teams.canReadOwn');
            /* @uses \Teams\ApiController::create() */
            $group->post('/teams', Teams\ApiController::class . ':create')
                ->setArgument('permission', 'teams.canCreate');
            /* @uses \Teams\ApiController::delete() */
            $group->delete('/teams/{team_id}', Teams\ApiController::class . ':delete')
                ->setArgument('permission', 'teams.canDeleteOwn');
            /* @uses \Teams\ApiController::update() */
            $group->put('/teams/{team_id}', Teams\ApiController::class . ':update')
                ->setArgument('permission', 'teams.canUpdateOwn');
        });
        
        $app->group('/views', function (RouteCollectorProxy $group) {
            //--- Guests
            /* @uses \Guest\ViewsController::pricing() */
            $group->get('/guest/pricing', Guest\ViewsController::class . ':pricing')
                ->setArgument('permission', Acl::PRIVILEGE_GUEST);
            /* @uses \Guest\ViewsController::about() */
            $group->get('/guest/about', Guest\ViewsController::class . ':about')
                ->setArgument('permission', Acl::PRIVILEGE_GUEST);
            /* @uses \Guest\ViewsController::documentation() */
            $group->get('/guest/documentation', Guest\ViewsController::class . ':documentation')
                ->setArgument('permission', Acl::PRIVILEGE_GUEST);
            /* @uses \Guest\ViewsController::contact() */
            $group->get('/guest/contact', Guest\ViewsController::class . ':contact')
                ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        });

        //*** Backdoor ***//
        $app->post('/backdoor/password', Users\ApiController::class . ':password')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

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