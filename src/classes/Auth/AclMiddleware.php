<?php
/**
 * Class AclMiddleware
 *
 * @package Auth
 */

namespace Auth;

use Core\Settings;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser;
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

                $token = (new Parser(new JoseEncoder()))->parse($token); // Parses from a string
                $this->userId = $token->claims()->get('user-id');
            }
        }

        if ($this->userId) {
            $mapper = new \Roles\Mapper($this->_container->get('db'));
            $this->roles = $mapper->getByUserId($this->userId);
        }

        if ($permission === Acl::PRIVILEGE_GUEST) {
            $this->_container->get('logger')->debug('Guest allowed on ' . $route->getPattern());

            if (!$this->isLogged) {
                return $handler->handle($request)
                    ->withHeader('Cache-Control', 'public')
                    ->withHeader('max-age', Settings::getInstance()->http_cache->max_age);
            }

            $exp = $token->claims()->get('exp', false);
            return $handler->handle($request)
                ->withHeader('Cache-Control', 'public')
                ->withHeader('max-age', $exp->getTimestamp() - (new \DateTime())->getTimestamp() - 10);
        }

        if (!$this->isLogged && $permission !== Acl::PRIVILEGE_GUEST_LOCAL) {
            $this->_container->get('logger')->info('Token is not present and resource is protected: Unauthorized');
            throw new Unauthorized('Resource is protected and not logged in');
        }

        $this->_container->set('loggedUserId', $this->userId);
        $resource = $request->getAttribute('resource');
        $bl = $this->_check($resource, $permission);
        if (!$bl) {
            $this->_container->get('logger')->info('Token is present and resource is protected but ACL fails');
            throw new Forbidden('Resource is not allowed for the logged in user: ' . $permission . ' requested.');
        }

        if (is_array($token) && array_key_exists('exp', $token)) {
            //--- Add a Cache-Control header, to make sure the page is not locally stored/cached
            return $handler
                ->handle($request->withAttribute('loggedUserId', $this->userId))
                ->withHeader('Cache-Control', 'no-store');
        }

        return $handler
            ->handle($request->withAttribute('loggedUserId', $this->userId))
            ->withHeader('Cache-Control', 'public')
            ->withHeader('max-age', Settings::getInstance()->http_cache->max_age);
    }

    /**
     * Check for all the roles the user have, if at least one works
     *
     * @param ResourceInterface $resource
     * @param string $privilege
     *
     * @return bool
     */
    private function _check(ResourceInterface $resource = null, $privilege = ''): bool
    {
        $acl = new \Auth\Acl();

        if ($this->roles === null) {
            trigger_error(__METHOD__ . "({$resource->getResourceId()}, $privilege): check for Guest", E_USER_NOTICE);
            return $acl->isAllowed(Acl::ROLE_GUEST, $resource, $privilege);
        }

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