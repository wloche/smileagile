<?php
/**
 * Class Redirect
 *
 * @package Core\Middleware
 */

declare(strict_types=1);

namespace Core\Middleware;

use Auth\CacheControl;
use Core\Settings;
use DI\Container;
use Fig\Http\Message\RequestMethodInterface;
use Fig\Http\Message\StatusCodeInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Factory\ResponseFactory as SlimPsr7ResponseFactory;

/**
 * Class Redirect
 *
 * In production, another host (f.e. the domain without `www`) or a plain http request redirected, once, to the same
 * address on the site's https one (the settings' `host`)
 *
 * - CloudFront reaches the instance over http: `X-Forwarded-Proto` has the visitor's scheme, the request's own never is
 *   the one to redirect to
 * - Before the routes and the authentication (added after them): the login token's check refuses another host
 * - AWS's health check => proceed
 *
 * @package Core\Middleware
 */
class Redirect implements MiddlewareInterface
{

    /**
     * @param Container $container
     * @param bool $enforced In production
     */
    public function __construct(private readonly Container $container, private readonly bool $enforced)
    {
    }

    /**
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->enforced || $request->getHeader('User-Agent') === ['ELB-HealthChecker/2.0']) {
            return $handler->handle($request);
        }

        $uri = $request->getUri();
        $settings = Settings::getInstance();

        $isHttps = $uri->getScheme() === 'https' || $request->getHeader('X-Forwarded-Proto') === ['https'];
        $toHttps = $settings->host->https_redirect && !$isHttps;
        $toDomain = $settings->host->domain_redirect && $uri->getHost() !== $settings->host->domain_name;
        if (!$toHttps && !$toDomain) {
            //--- URI as expected => proceed
            return $handler->handle($request);
        }

        $target = $uri;
        if ($toHttps || $isHttps) {
            //--- No port: the instance's (80) isn't the site's
            $target = $target->withScheme('https')->withPort(null);
        }
        if ($toDomain) {
            $target = $target->withHost($settings->host->domain_name);
        }
        $this->container->get('logger')->warning("Redirect '$uri' to '$target'");

        //--- 308: as a 301, but the method and the body kept (a 301 turns a POST into a GET)
        $isRead = in_array($request->getMethod(), [RequestMethodInterface::METHOD_GET, RequestMethodInterface::METHOD_HEAD], true);

        return (new SlimPsr7ResponseFactory)
            ->createResponse($isRead ? StatusCodeInterface::STATUS_MOVED_PERMANENTLY : StatusCodeInterface::STATUS_PERMANENT_REDIRECT)
            ->withHeader('Location', (string) $target)
            //--- Or a browser may keep it for good
            ->withHeader('Cache-Control', CacheControl::public($settings->http_cache->max_age));
    }

}
