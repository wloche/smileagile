<?php
/**
 * Class ResourcesMiddleware
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

use Core\Exception\Range;
use Fig\Http\Message\RequestMethodInterface;
use Psr\Http\Server\MiddlewareInterface;
use DI\Container;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Class ResourcesMiddleware
 *
 * @package Core
 */
class ResourcesMiddleware implements MiddlewareInterface
{

    private Container $_container;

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
        try {
            $resource = $this->_getResource($request);
            $request = $request->withAttribute('resource', $resource);
        } catch (Exception\Range $e) {
            $this->_container->get('logger')->debug($e->getMessage());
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
     * @throws Exception\NotFound
     * @throws Exception\Runtime
     */
    private function _getResource(ServerRequestInterface $request): ResourceInterface
    {
        $splitUri = explode('/', trim($request->getUri()->getPath(), '/'));
        if (!in_array($splitUri[0], ['views', 'api'], true)) {
            throw new Range("Unsupported URI '{$splitUri[0]}', must be either 'views' or 'api'");
        }

        if (count($splitUri) < 2) {
            throw new Range('Unsupported resource');
        }

        $resource = $splitUri[1];
        if (count($splitUri) >= 3) {
            //# 'new', 'current' or an id
            $id = $splitUri[2];
        } elseif ($request->getMethod() === RequestMethodInterface::METHOD_POST) {
            //# Force 'new' as POST => ADD/CREATE
            $id = 'new';
        } else {
            $id = null;
        }

        //--- The login token's claims (the JWT middleware's, from the header or the cookie): none on a guest route
        $token = $request->getAttribute('token');
        $userId = is_array($token) ? ($token['user-id'] ?? null) : null;

        $factory = new \Auth\ResourceFactory($this->_container->get('db'));
        return $factory->factory($resource, $id, $userId);
    }

}