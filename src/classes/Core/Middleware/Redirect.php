<?php
/**
 * Class Redirect
 *
 * @package Core\Middleware
 */

declare(strict_types=1);

namespace Core\Middleware;

use Core\Settings;
use Core\Env;
use Fig\Http\Message\RequestMethodInterface;
use Psr\Http\Server\MiddlewareInterface;
use DI\Container;
use Slim\Psr7\Factory\ResponseFactory as SlimPsr7ResponseFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Fig\Http\Message\StatusCodeInterface;

/**
 * Class Redirect
 *
 * - Based on the scheme and domain name + settings, might redirect to the expected host
 * - If @see Settings::isUnderMaintenance() and not a GET => 503

 *
 * @package Core\Middleware
 */
class Redirect implements MiddlewareInterface
{

    /** @var Container */
    private $_container;

    /**
     * ResourcesMiddleware constructor
     *
     * @param Container $container
     */
    public function __construct(Container $container)
    {
        $this->_container = $container;
    }

    /**
     * Based on the scheme and domain name + settings, might redirect to the expected host
     * If @see Settings::isUnderMaintenance() and not a GET and not on localhost => 503
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $uri = $request->getUri();
        if ($request->getMethod() !== RequestMethodInterface::METHOD_GET) {
            if ($uri->getHost() !== 'localhost' && Settings::isUnderMaintenance()) {
                $response = (new SlimPsr7ResponseFactory)->createResponse(StatusCodeInterface::STATUS_SERVICE_UNAVAILABLE);
                trigger_error("Site is under maintenance, '{$request->getMethod()} {$request->getUri()}' is discarded", E_USER_NOTICE);
                $this->_container->get('logger')->warning("Site is under maintenance, '{$request->getMethod()} {$request->getUri()}' is discarded");
                return $response;
            }
        }

        if (!Env::isProd() || $request->getHeader('User-Agent') === ['ELB-HealthChecker/2.0']) {
            //--- non Prod or AWS ELB check => proceed
            return $handler->handle($request);
        }

        $redirect = false;

        if (
            Settings::getInstance()->host->https_redirect
            && $uri->getScheme() !== 'https'
        ) {
            //--- Are we behind a Load Balancer w/ some translation magic?
            $forwardedScheme = $request->getHeader('X-Forwarded-Proto');
            if ($forwardedScheme !== ['https']) {
                // Either null of http
                $this->_container->get('logger')->warning('http => https');
                $uri = $uri->withScheme('https')->withPort(443);
                $redirect = true;
            }
        }

        if (
            Settings::getInstance()->host->domain_redirect
            && $uri->getHost() !== Settings::getInstance()->host->domain_name
        ) {
            $host = Settings::getInstance()->host->domain_name;
            $this->_container->get('logger')->warning($uri->getHost() . ' => ' . $host);
            $uri = $uri->withHost($host);
            $redirect = true;
        }

        if ($redirect) {
            $response = (new SlimPsr7ResponseFactory)->createResponse(StatusCodeInterface::STATUS_MOVED_PERMANENTLY);
            $this->_container->get('logger')->warning( "Redirect to '$uri'");
            return $response->withHeader('Location', (string) $uri);
        }

        //--- URI as expected => proceed
        return $handler->handle($request);
    }

}