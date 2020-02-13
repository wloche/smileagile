<?php
/**
 * Class AclMiddleware
 *
 * @package Auth
 */

namespace Auth;

use Psr\Http\Server\MiddlewareInterface;
use DI\Container;
use Core\Exception\Forbidden;
use Core\Exception\Unauthorized;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Routing\Route;
use Slim\Routing\RouteContext;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Laminas\Permissions\Acl\Role\RoleInterface;

/**
 * Class AclMiddleware
 *
 * @package Auth
 */
class AclMiddleware implements MiddlewareInterface
{

    /** @var Container */
    private $_container;

    /** @var string Permissions */
    private static $permission = '';

    /** @var bool Is the user logged? */
    private static $isLogged = false;

    /**
     * AclMiddleware constructor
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
        $routeContext = RouteContext::fromRequest($request);
        $route = $routeContext->getRoute();

        self::$isLogged = (array_key_exists('token', $request->getCookieParams()));

        /** @var $route Route */
        $permission = $route->getArgument('permission', Acl::PRIVILEGE_NONE);
        self::$permission = $permission;

        if ($permission === Acl::PRIVILEGE_GUEST) {
            $this->_container->get('logger')->info('Guest allowed on ' . $route->getPattern());
            return $handler->handle($request);
        }

        $resource = $request->getAttribute('resource');
        if ($resource !== null && $permission !== Acl::PRIVILEGE_GUEST) {
            $token = $request->getAttribute('token');
            if (!is_array($token) || !array_key_exists('user-id', $token)) {
                $this->_container->get('logger')->info('Token is not present and resource is protected: Unauthorized');
                throw new Unauthorized('Resource is protected and not logged in');
            }

            $mapper = new \Roles\Mapper($this->_container->get('db'));
            $roles = $mapper->getByUserId($token['user-id']);

            $bl = $this->_check($roles, $resource, $permission);
            if (!$bl) {
                $this->_container->get('logger')->info('Token is present and resource is protected but ACL fails');
                throw new Forbidden('Resource is not allowed for the logged in user: ' . $permission . ' requested.');
            }
        } else {
            $error = __METHOD__ . "(): NOT PASSED: permission=$permission";
            if ($resource === null) {
                $error .= ', resource IS null';
            }

            $this->_container->get('logger')->error($error);
        }

        return $handler->handle($request);
    }

    /**
     * Check for all the roles the user have, if at least one works
     *
     * @param \Roles\Entities $roles
     * @param ResourceInterface $resource
     * @param string $privilege
     *
     * @return bool
     */
    private function _check($roles, $resource, $privilege): bool
    {
        $acl = new \Auth\Acl();

        foreach ($roles as $role) {
            /** @var $role RoleInterface */
            if ($acl->isAllowed($role, $resource, $privilege)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Return the whether the user is logged
     *
     * @return bool
     */
    public static function isLogged(): bool
    {
        return self::$isLogged;
    }

    /**
     * Return the current permission
     *
     * @return string
     */
    public static function getPermission(): string
    {
        return self::$permission;
    }

}