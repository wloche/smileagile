<?php


namespace Core;


use Auth\Acl;
use Core\Exception\Range;
use Fig\Http\Message\StatusCodeInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;
use Slim\Routing\Route;
use Tuupola\Http\Factory\ResponseFactory;
use Slim\Routing\RouteContext;

class ResourcesMiddleware implements \Psr\Http\Server\MiddlewareInterface
{

    /** @var \DI\Container */
    private $_container;

    public function __construct(\DI\Container $container)
    {
        $this->_container = $container;
    }

    /**
     * Process a request in PSR-15 style and return a response.
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        echo '<pre>++' . __METHOD__ . '(): ' . spl_object_id($request) . '++</pre>';

//        $response = $handler->handle($request);

//        ["user-id"]=> int(1)
//        ["roles"]=> string(37) "|USERS.ADMIN|TEAMS.ADMIN|TEAMS.OWNER|"

//        $user = $request->getAttribute('user');
//        $permission = $request->getAttribute('permission');
//        var_dump($user, $permission, $token);
//        $token = $request->getAttribute('token');
//        var_dump($token);


        $routeContext = RouteContext::fromRequest($request);
        $route = $routeContext->getRoute();
//        var_dump($route);


        // /** @var $route Route */
//        $resource = self::_getResource($route);

        try {
            $resource = $this->_getResource($request);
            $request = $request->withAttribute('resource', $resource);

            echo '### withAttribute(resource):' . get_class($resource) . ' ###';

            //var_dump($request->getAttribute('resource'));

            echo '### withAttribute(resource):' . get_class($request->getAttribute('resource')) . ' ###';

        } catch (Exception\Range $e) {
            $this->_container->get('logger')->info($e->getMessage());
        }

//        var_dump($request->getUri()->getPath());







//        var_dump($request->getAttributes());

//        $route = $request->getAttribute('route');
//        var_dump($route);

//        $permission = $route->getArgument('permission', Acl::PRIVILEGE_NONE);
//        var_dump($permission);


        //$acl = new \Auth\Acl();

        /*
        if (!$acl->check($permission)) {
//            if ($user->isAllowed($permission) === false) {
                return new Response(StatusCodeInterface::STATUS_FORBIDDEN);
//            }
        }
        */
//        $token['user-id']
//        $acl->withUser($user);

        $response = $handler->handle($request);

        echo '<pre>--' . __METHOD__ . '(): ' . spl_object_id($request) . '--</pre>';

        return $response;
    }

    /**
     *
     * @param ServerRequestInterface $request
     *
     * @return \Zend\Permissions\Acl\Resource\ResourceInterface
     *
     * @throws Exception\Range
     * @throws \DI\DependencyException
     * @throws \DI\NotFoundException
     */
    private function _getResource(ServerRequestInterface $request): \Zend\Permissions\Acl\Resource\ResourceInterface
    {
        [$context, $resource, $id] = explode('/', trim($request->getUri()->getPath(), '/'));

        echo '<pre>';
        var_dump($request->getUri()->getPath(), $context, $resource, $id);
//        var_dump($route->get());
        echo '</pre>';


        $factory = new \Auth\ResourceFactory($this->_container->get('db'));
        return $factory->factory($resource, $id);

//        return [$resource, $id];
    }

}