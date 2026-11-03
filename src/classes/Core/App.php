<?php
/**
 * Class App
 *
 * @package Core
 * @OA\Info(title="Team Happiness", version="1.1.0")
 */

namespace Core;

use Auth\Acl;
use PhpMyAdmin\Twig\Extensions\I18nExtension;
use Slim\Middleware\ContentLengthMiddleware;
use Slim\Routing\RouteCollectorProxy;
use DI\Container;

use Charts;
use Guest;
use Health;
use Slim\Views\TwigExtension;
use Surveys;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Teams;
use Votes;
use Users;

use Twig\Loader\FilesystemLoader;


use Psr\Http\Message\ServerRequestInterface;
use Slim\Factory\AppFactory;
use Throwable;

use Slim\Views\Twig;
use Slim\Views\TwigMiddleware;

use JimTools\JwtAuth\Decoder\FirebaseDecoder;
use JimTools\JwtAuth\Exceptions\AuthorizationException;
use JimTools\JwtAuth\Middleware\JwtAuthentication;
use JimTools\JwtAuth\Options;
use JimTools\JwtAuth\Secret;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Class App
 *
 * @package Core
 */
class App
{
    /** @var \Slim\App Instance of the Slim application */
    private $_app;
    /** @var \Slim\App Singleton */
    private static $_instance;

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

            $file_handler = new \Monolog\Handler\StreamHandler(
                dirname(__DIR__, 3) . '/logs/app2.log',
                \Monolog\Logger::INFO
            );
            $logger->pushHandler($file_handler);

            //    $php_console_handler = new \Monolog\Handler\PHPConsoleHandler();
            //    $logger->pushHandler($php_console_handler);

            return $logger;
        });

        try {
            $container->set('db', Env::getDb());
        } catch (\PDOException $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
        }

        $container->set('resourceFactory', function($container) {
            return new \Auth\ResouceFactory($container->get('db'));
        });

//        $container['myController'] = function($c) {
//            return new MyController($c->get(‘db’));
//        };

        $authAclMiddleware = new \Auth\AclMiddleware($container);
        $app->addMiddleware(new Middleware\UserProfile($container));

        // Add Twig-View Middleware
        $basePath = '/';
        $routeParser = $app->getRouteCollector()->getRouteParser();
        //--- Absolute: the app runs from public/, the tests and the scripts from elsewhere
        $twig = Twig::create(dirname(__DIR__, 2) . '/templates'); //, ['cache' => '/tmp' /*'../cache'*/]);
        $twig->addExtension(new I18nExtension());
        $twigMiddleware = new TwigMiddleware($twig, $routeParser, $basePath); // $container
        $app->addMiddleware($twigMiddleware);
        $twig->addExtension(new \Core\Twig\AppExtension($authAclMiddleware));
        $twig->addExtension(new \Core\Twig\AssetExtension());
        $container->set('view', $twig);

        $app->addMiddleware(new \Core\Middleware\Redirect($container));
        $app->addMiddleware($authAclMiddleware);
        $app->addMiddleware(new \Core\ResourcesMiddleware($container));

        $this->_setRoutes($app);

//        $logger = new \Monolog\Logger("jwt");
//        $rotating = new \Monolog\Handler\RotatingFileHandler(dirname(__DIR__, 3) . '/logs/jwt.log', 0, \Monolog\Logger::DEBUG);
//        $logger->pushHandler($rotating);

        $app->addMiddleware(new JwtAuthentication(
            new Options(isSecure: true, relaxed: Env::getRelaxedHosts()),
            new FirebaseDecoder(new Secret(Env::getJwtSecret(), 'HS256')),
            [ new \Auth\RequestAclRule() ]
        ));

        //--- MCP server (/mcp): personal access tokens only, checked before the JWT middleware (#921)
        $app->addMiddleware(new \Auth\McpAccessTokenMiddleware($container));

        //--- JWT missing or invalid: JSON for the API, login page for the views
        $app->add(function (ServerRequestInterface $request, RequestHandlerInterface $handler) use ($app) {
            try {
                return $handler->handle($request);
            } catch (AuthorizationException $e) {
                $response = $app->getResponseFactory()->createResponse(401);
                $uri = $request->getUri();

                //--- A login cookie no longer valid (expired, an account deactivated or deleted): cleared
                if (array_key_exists('token', $request->getCookieParams())) {
                    $response = \Auth\Session::clear($response);
                }

                if ($uri->getPath() === '/mcp') {
                    //--- MCP request => JSON, and where to get a token: OAuth discovery (#926)
                    return $response
                        ->withHeader('Content-Type', 'application/json')
                        ->withHeader('WWW-Authenticate', 'Bearer resource_metadata="'
                            . \Core\Request::baseUrl($request) . '/.well-known/oauth-protected-resource/mcp"');
                }
                if (strpos((string) $uri, '/api/') !== false) {
                    //--- API request => JSON
                    return $response->withHeader('Content-Type', 'application/json');
                }

                $routeParser = $app->getRouteCollector()->getRouteParser();
                $loginUrl = $routeParser->urlFor('users.login', [], ['back_uri' => $uri->getPath()]);

                return $response
                    ->withHeader('Location', $loginUrl)
                    ->withStatus(302);
            }
        });

        //--- Set localization
        $app->addMiddleware(new \Core\Middleware\Localization($container));

        $contentLengthMiddleware = new ContentLengthMiddleware();
        $app->addMiddleware($contentLengthMiddleware);

        if (!Env::isProd()) {
            $app->addMiddleware(new \Core\Middleware\XdebugCoverage($container));
        }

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

        $app->addMiddleware($errorMiddleware);
        $app->addMiddleware(new \Tuupola\Middleware\ServerTimingMiddleware);

        //--- First: only the requests through CloudFront, in production
        $app->addMiddleware(Middleware\OriginVerify::fromEnv());

        $this->_app = $app;
        self::$_instance = $app;
    }

    /**
     * Add the routes to the service
     *
     * @param \Slim\App $app
     */
    private function _setRoutes(\Slim\App $app): void
    {
        $app->group('', Routes\Root::class . ':views');
        $app->group('', \OAuth\Routes::class . ':views');
        $app->group('/views', Routes\Guest::class . ':views');
        $app->group('/views', \Teams\Routes::class . ':views');
        $app->group('/views', Routes\Users::class . ':views');
        $app->group('/views', \SocialLogin\Routes::class . ':views');
        $app->group('/views', Routes\Surveys::class . ':views');
        $app->group('/views', Routes\Organizations::class . ':views');
        $app->group('/views', Routes\Ownership::class . ':views');
        $app->group('/views', \Poker\Routes::class . ':views');
        $app->group('/views', \Admin\Routes::class . ':views');

        $app->group('', Routes\Root::class . ':api');
        $app->group('/api', \Teams\Routes::class . ':api');
        $app->group('/api', Routes\Users::class . ':api');
        $app->group('/api', \SocialLogin\Routes::class . ':api');
        $app->group('', Routes\Surveys::class . ':api');
        $app->group('/api', Routes\Organizations::class . ':api');
        $app->group('/api', Routes\Ownership::class . ':api');
        $app->group('/api', \Poker\Routes::class . ':api');
        $app->group('/api', \Admin\Routes::class . ':api');
        $app->group('/api', \Settings\Routes::class . ':api');
        $app->group('/api', \Messages\Routes::class . ':api');
        $app->group('/api', \Tokens\Routes::class . ':api');
        $app->group('/api', \ApiTokens\Routes::class . ':api');
        $app->group('/api', \McpServer\Routes::class . ':api');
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

    /**
     * Singleton
     * @return \Slim\App
     */
    public static function getInstance(): \Slim\App
    {
        if (self::$_instance === null) {
            $app = new self();
        }
        return self::$_instance;
    }

}