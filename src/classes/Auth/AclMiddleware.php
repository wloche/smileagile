<?php
/**
 * Class AclMiddleware
 *
 * @package Auth
 */

namespace Auth;

use Lcobucci\JWT\Parser;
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

    /** @var int */
    private $userId = 0;

    /** @var string Permissions */
    private $permission = '';

    /** @var bool Is the user logged? */
    private $isLogged = false;

    /** @var \Roles\Entities */
    private $roles;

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
     * @param ServerRequestInterface $request
     * @param RequestHandlerInterface $handler
     * @return ResponseInterface
     * @throws Forbidden
     * @throws Unauthorized
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     * @throws \DI\DependencyException
     * @throws \DI\NotFoundException
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $routeContext = RouteContext::fromRequest($request);
        $route = $routeContext->getRoute();

        /** @var $route Route */
        $permission = $route->getArgument('permission', Acl::PRIVILEGE_NONE);
        $this->permission = $permission;

        $token = $request->getAttribute('token');
        if (is_array($token) && array_key_exists('user-id', $token)) {
            $this->userId = $token['user-id'];
            $this->isLogged = true;
        } else {
            $this->isLogged = (array_key_exists('token', $request->getCookieParams()));

            if ($this->isLogged) {
                $token = $request->getCookieParams()['token'];

                $token = (new Parser())->parse($token); // Parses from a string
                $token->getClaims(); // Retrieves the token claims
                $this->userId = $token->getClaim('user-id');
            }
        }

        if ($this->userId) {
            $mapper = new \Roles\Mapper($this->_container->get('db'));
            $this->roles = $mapper->getByUserId($this->userId);
        }

        if ($permission === Acl::PRIVILEGE_GUEST) {
            $this->_container->get('logger')->info('Guest allowed on ' . $route->getPattern());
            return $handler->handle($request);
        }

        $resource = $request->getAttribute('resource');
        if ($resource !== null && $permission !== Acl::PRIVILEGE_GUEST) {
            if (!$this->isLogged) {
                $this->_container->get('logger')->info('Token is not present and resource is protected: Unauthorized');
                throw new Unauthorized('Resource is protected and not logged in');
            }

            $bl = $this->_check($resource, $permission);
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

        if (is_array($token) && array_key_exists('exp', $token)) {
            //--- Add an expires header, 10s prior to the token, forcing the page refresh
            $expDate = date(DATE_RFC2822, $token['exp'] - 10);
            return $handler
                ->handle($request->withAttribute('loggedUserId', $this->userId))
                ->withHeader('Expires', $expDate);
        }

        return $handler->handle($request->withAttribute('loggedUserId', $this->userId));
    }

    /**
     * Check for all the roles the user have, if at least one works
     *
     * @param ResourceInterface $resource
     * @param string $privilege
     *
     * @return bool
     */
    private function _check($resource, $privilege): bool
    {
        $acl = new \Auth\Acl();

        foreach ($this->roles as $role) {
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
    public function isLogged(): bool
    {
        return $this->isLogged;
    }

    /**
     * Return the current permission
     *
     * @return string
     */
    public function getPermission(): string
    {
        return $this->permission;
    }

    /**
     * Return the current permission
     * @param string $role
     * @return bool
     */
    public function hasRole($role): bool
    {
        if ($this->roles === null) {
            return false;
        }
        return $this->roles->has($role);
    }

}