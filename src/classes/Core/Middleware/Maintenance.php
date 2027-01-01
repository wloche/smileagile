<?php
/**
 * Class Maintenance
 *
 * @package Core\Middleware
 */

declare(strict_types=1);

namespace Core\Middleware;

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
 * Class Maintenance
 *
 * Under maintenance (@see Settings::isUnderMaintenance()), the pages are read, every change refused: 503 for anything
 * but a GET, except on localhost
 *
 * @package Core\Middleware
 */
class Maintenance implements MiddlewareInterface
{

    /**
     * @param Container $container
     */
    public function __construct(private readonly Container $container)
    {
    }

    /**
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (
            $request->getMethod() !== RequestMethodInterface::METHOD_GET
            && $request->getUri()->getHost() !== 'localhost'
            && Settings::isUnderMaintenance()
        ) {
            $message = "Site is under maintenance, '{$request->getMethod()} {$request->getUri()}' is discarded";
            trigger_error($message, E_USER_NOTICE);
            $this->container->get('logger')->warning($message);

            return (new SlimPsr7ResponseFactory)->createResponse(StatusCodeInterface::STATUS_SERVICE_UNAVAILABLE);
        }

        return $handler->handle($request);
    }

}
