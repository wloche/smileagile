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

    public function __construct(private readonly Twig $twig, private readonly RouteCollector $router)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $uri = $request->getUri();
        $this->twig->addExtension(new class ($this->router, $uri) extends AbstractExtension {

            public function __construct(private readonly RouteCollector $router, private readonly UriInterface $uri)
            {
            }

            public function getFunctions(): array
            {
                $twigRuntimeExtension = new TwigRuntimeExtension($this->router->getRouteParser(), $this->uri);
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