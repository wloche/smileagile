<?php


namespace Auth;

use Auth\Acl;
//use Auth\Acl;
use Core\Exception\Forbidden;
use Fig\Http\Message\StatusCodeInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;
use Slim\Routing\Route;
use Tuupola\Http\Factory\ResponseFactory;
use Slim\Routing\RouteContext;

class AclMiddleware implements \Psr\Http\Server\MiddlewareInterface
{
    /**
     * Process a request in PSR-15 style and return a response.
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {

        echo '<pre>++' . __METHOD__ . '(): ' . spl_object_id($request) . '++</pre>';

        $response = $handler->handle($request);

//        ["user-id"]=> int(1)
//        ["roles"]=> string(37) "|USERS.ADMIN|TEAMS.ADMIN|TEAMS.OWNER|"

//        $user = $request->getAttribute('user');
//        $permission = $request->getAttribute('permission');
//        var_dump($user, $permission, $token);
        $token = $request->getAttribute('token');
        var_dump($token['roles']);


        $routeContext = RouteContext::fromRequest($request);
        $route = $routeContext->getRoute();
//        var_dump($route);


        /** @var $route Route */
//        var_dump($request->getAttributes());

//        $route = $request->getAttribute('route');
//        var_dump($route);

        $permission = $route->getArgument('permission', Acl::PRIVILEGE_NONE);
        var_dump($permission);


        $resource = $request->getAttribute('resource');
        if ($resource !== null && $permission !== Acl::PRIVILEGE_NONE) {
            $roles = \Auth\Jwt::claimToArray($token['roles']);
            $bl = $this->_check($roles, $resource, $permission);
            if (!$bl) {
                throw new Forbidden('Resource is not allowed');
            } else {
                echo '=== ALL GOOD ===';
            }
        }else {
            echo "=== NOT PASSED: permission=$permission ===";
            if ($resource === null) {
                echo "|=== resource IS null ===";
            }
        }

        /*
        if (!$acl->check($permission)) {
//            if ($user->isAllowed($permission) === false) {
                return new Response(StatusCodeInterface::STATUS_FORBIDDEN);
//            }
        }
        */
//        $token['user-id']
//        $acl->withUser($user);

        echo '<pre>--' . __METHOD__ . '(): ' . spl_object_id($request) . '--</pre>';

        return $response;
    }

    private function _check($roles, $resource, $privilege)
    {
        $acl = new \Auth\Acl();

        foreach ($roles as $role) {
            if ($acl->isAllowed($role, $resource, $privilege)) {
                return true;
            }
        }

        return false;

    }

//    public function __invoke(ServerRequestInterface $request, ResponseFactoryInterface $response, $next)
//    {
//
//        var_dump(__METHOD__ . '(): ' . __LINE__);
//
//
//        $user = $request->getAttribute('user'); // set in an earlier middleware
//
//        // retrieve the configured permission value
//        $route = $request->getAttribute('route');
//        $permission = $route->getArgument('permission', 'canDoNothing');
//
//        if ($user->isAllowed($permission) === false) {
//            return new Response(StatusCode::HTTP_FORBIDDEN);
//        }
//
//        return $next($request, $response);
//    }
}