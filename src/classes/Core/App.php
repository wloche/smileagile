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
        $twig->addExtension(new \Core\Twig\AppExtension());
        $twig->addExtension(new \Core\Twig\AssetExtension());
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
        $app->group('', Routes\Root::class . ':views');
        $app->group('/views', Routes\Guest::class . ':views');
        $app->group('/views', Routes\Teams::class . ':views');
        $app->group('/views', Routes\Users::class . ':views');
        $app->group('/views', Routes\Surveys::class . ':views');

        $app->group('', Routes\Root::class . ':api');
        $app->group('/api', Routes\Teams::class . ':api');
        $app->group('/api', Routes\Users::class . ':api');
        $app->group('', Routes\Surveys::class . ':api');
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