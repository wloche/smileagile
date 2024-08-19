<?php
/**
 * Class Localization
 *
 * @package Core\Middleware
 */

declare(strict_types=1);

namespace Core\Middleware;

//use Core\Exception\Runtime;
//use Core\Locale;
//use Core\Env;
//
//use Core\Settings;
//
//use HansOtt\PSR7Cookies\InvalidArgumentException;
//use HansOtt\PSR7Cookies\SetCookie;
//use Psr\Http\Server\MiddlewareInterface;
//use DI\Container;
//use Psr\Http\Message\ResponseInterface;
//use Psr\Http\Message\ServerRequestInterface;
//use Psr\Http\Server\RequestHandlerInterface;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\App;
use Slim\Routing\RouteCollector;
use Slim\Views\Twig;
use Slim\Views\TwigRuntimeExtension;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;


/**
 * Class Localization
 *
 * @package Core\Middleware
 */
class TwigMiddleware implements MiddlewareInterface
{

    private Twig $twig;
    private RouteCollector $router;

    public function __construct(Twig $twig, RouteCollector $router)
    {
        $this->twig   = $twig;
        $this->router = $router;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $uri = $request->getUri();
        $this->twig->addExtension(new class ($this->router, $uri) extends AbstractExtension {

            private $router;
            private $uri;

            public function __construct(RouteCollector $router, UriInterface $uri)
            {
                $this->router = $router;
                $this->uri    = $uri;
            }

            public function getFunctions(): array
            {
                $twigRuntimeExtension = new TwigRuntimeExtension($this->router->getRouteParser(), $this->uri);
//                $twigRuntimeExtension->urlFor()
                return [
                    new TwigFunction('base_path', function () : string {
                        return $this->router->getBasePath();
                    }),
                    new TwigFunction('full_url_for', function (string $routeName, array $data = [], array $queryParams = []) : string {
                        return $this->router->getRouteParser()->fullUrlFor($this->uri, $routeName, $data, $queryParams);
                    }),
                    new TwigFunction('current_url', [$twigRuntimeExtension, 'getCurrentUrl']),
                    new TwigFunction('url_for', [$twigRuntimeExtension, 'urlFor']),
                ];
            }

        });
        return $handler->handle($request);
    }

}