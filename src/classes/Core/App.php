<?php
/**
 * Class App
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

use PhpMyAdmin\Twig\Extensions\I18nExtension;
use Slim\Middleware\ContentLengthMiddleware;
use DI\Container;

use Psr\Http\Message\ServerRequestInterface;
use Slim\Factory\AppFactory;
use Throwable;

use Slim\Views\Twig;
use Slim\Views\TwigMiddleware;

use Auth\AuthorizationException;
use Auth\JwtAuthentication;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Class App
 *
 * @package Core
 */
class App
{
    /** Days of the app's log kept (a file a day); the server's logs too (.platform/hooks/postdeploy/10_logrotate.sh) */
    public const int LOG_DAYS = 30;
    /** The app's log, before its date: logs/app-YYYY-MM-DD.log ({@see logFile()}) */
    private const string LOG_FILE = 'logs/app.log';

    /** Instance of the Slim application */
    private \Slim\App $app;
    /** Singleton: the Slim application */
    private static ?\Slim\App $instance = null;

    /**
     * The app's log of a day, as Monolog's RotatingFileHandler names it
     *
     * @param \DateTimeInterface|null $day Today by default
     *
     * @return string Its path
     */
    public static function logFile(?\DateTimeInterface $day = null): string
    {
        return dirname(__DIR__, 3) . '/' . str_replace('.log', '-' . ($day ?? new \DateTimeImmutable())->format('Y-m-d') . '.log', self::LOG_FILE);
    }

    /**
     * App constructor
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

            //--- A file a day, logs/app-YYYY-MM-DD.log, the last LOG_DAYS kept (the privacy policy's period)
            $file_handler = new \Monolog\Handler\RotatingFileHandler(
                dirname(__DIR__, 3) . '/' . self::LOG_FILE,
                self::LOG_DAYS,
                \Monolog\Level::Info
            );
            $logger->pushHandler($file_handler);

            return $logger;
        });

        try {
            $container->set('db', Env::getDb());
        } catch (\PDOException $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
        }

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

        $this->setRoutes($app);

        $app->addMiddleware(new JwtAuthentication(Env::getRelaxedHosts(), new \Auth\RequestAclRule()));

        //--- MCP server (/mcp): personal access tokens only, checked before the JWT middleware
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
                    //--- MCP request => JSON, and where to get a token: OAuth discovery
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
            $app->addMiddleware(new \Core\Middleware\XdebugCoverage());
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

        // Add Error Middleware: the details from the environment's flag (a text, f.e. "1" or "0"), else in dev
        $displayErrorDetails = array_key_exists('DISPLAY_ERROR_DETAILS', $_SERVER)
            ? (bool) $_SERVER['DISPLAY_ERROR_DETAILS']
            : Env::isDev();

        $errorMiddleware = $app->addErrorMiddleware(true, true, $displayErrorDetails);
        $errorMiddleware->setDefaultErrorHandler($customErrorHandler);

        $app->addMiddleware($errorMiddleware);
        $app->addMiddleware(new \Tuupola\Middleware\ServerTimingMiddleware);

        //--- First: only the requests through CloudFront, in production
        $app->addMiddleware(Middleware\OriginVerify::fromEnv());

        $this->app = $app;
        self::$instance = $app;
    }

    /**
     * Add the routes to the service
     *
     * @param \Slim\App $app
     */
    private function setRoutes(\Slim\App $app): void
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
        $app->group('/views', \Admin\Routes::class . ':views');

        $app->group('', Routes\Root::class . ':api');
        $app->group('/api', \Teams\Routes::class . ':api');
        $app->group('/api', Routes\Users::class . ':api');
        $app->group('/api', \SocialLogin\Routes::class . ':api');
        $app->group('', Routes\Surveys::class . ':api');
        $app->group('/api', Routes\Organizations::class . ':api');
        $app->group('/api', Routes\Ownership::class . ':api');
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
        return $this->app;
    }

    /**
     * Singleton
     * @return \Slim\App
     */
    public static function getInstance(): \Slim\App
    {
        if (self::$instance === null) {
            new self();
        }
        return self::$instance;
    }

}