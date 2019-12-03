<?php
/**
 * Class ResourcesMiddleware
 *
 * @package Core
 */

namespace Core;

use Core\Exception\Range;
use Psr\Http\Server\MiddlewareInterface;
use DI\Container;
use Zend\Permissions\Acl\Resource\ResourceInterface;
//use Auth\Acl;
//use Core\Exception\Range;
//use Fig\Http\Message\StatusCodeInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
//use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Server\RequestHandlerInterface;
//use Slim\Psr7\Response;
//use Slim\Routing\Route;
//use Tuupola\Http\Factory\ResponseFactory;
use Slim\Routing\RouteContext;

/**
 * Class ResourcesMiddleware
 *
 * @package Core
 */
class ResourcesMiddleware implements MiddlewareInterface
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
     * Process a request in PSR-15 style and return a response
     *
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        //$routeContext = RouteContext::fromRequest($request);
        try {
            $resource = $this->_getResource($request);
            $request = $request->withAttribute('resource', $resource);
        } catch (Exception\Range $e) {
            $this->_container->get('logger')->info($e->getMessage());
        }

        return $handler->handle($request);
    }

    /**
     * Retrieve the {@see \Core\Entity} according to the URI
     *
     * @param ServerRequestInterface $request
     *
     * @return ResourceInterface
     *
     * @throws Exception\Range
     * @throws \DI\DependencyException
     * @throws \DI\NotFoundException
     */
    private function _getResource(ServerRequestInterface $request): ResourceInterface
    {
        $splitUri = explode('/', trim($request->getUri()->getPath(), '/'));
        if (!in_array($splitUri[0], ['views', 'api'])) {
            throw new Range("Unsupported URI '{$splitUri[0]}', must be either 'views' or 'api'");
        }

        if (count($splitUri) >= 3) {
            [/* $context */, $resource, $id] = $splitUri;

            $factory = new \Auth\ResourceFactory($this->_container->get('db'));
            return $factory->factory($resource, $id);
        }
        throw new Range('Unsupported resource');
    }

}