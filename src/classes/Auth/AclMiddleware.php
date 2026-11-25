<?php
/**
 * Class AclMiddleware
 *
 * @package Auth
 */

declare(strict_types=1);

namespace Auth;

use Core\Settings;
use Psr\Http\Server\MiddlewareInterface;
use DI\Container;
use Core\Exception\Forbidden;
use Core\Exception\Unauthorized;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Routing\Route;
use Slim\Routing\RouteContext;
use Laminas\Permissions\Acl\Resource\GenericResource;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Laminas\Permissions\Acl\Role\RoleInterface;

/**
 * Class AclMiddleware
 *
 * @package Auth
 */
class AclMiddleware implements MiddlewareInterface
{


    /** The signed in user, from the login token's claims; null when signed out (deactivated) */
    private ?int $userId = 0;

    /** The route's permission */
    private string $permission = '';

    /** Is the user logged? */
    private bool $isLogged = false;

    /** The user's roles: null for a guest */
    private ?\Roles\Entities $roles = null;

    /**
     * AclMiddleware constructor
     *
     * @param Container $container
     */
    public function __construct(private readonly Container $container)
    {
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

        /** @var Route $route */
        $permission = (string) $route->getArgument('permission', Acl::PRIVILEGE_NONE);
        $this->permission = $permission;

        $token = $request->getAttribute('token');
        if (is_array($token) && array_key_exists('user-id', $token)) {
            $this->userId = (int) $token['user-id'];
            $this->isLogged = true;
        } else {
            $this->isLogged = (array_key_exists('token', $request->getCookieParams()));

            if ($this->isLogged) {
                $token = $request->getCookieParams()['token'];

                $token = Jwt::parse($token); // Parses from a string and verifies the signature
                $this->userId = (int) $token->claims()->get('user-id');
            }
        }

        //--- Deactivated by an admin, or deleted, since the login cookie or the token was issued: not signed in anymore
        $signedOut = false;
        if ($this->userId && !(new \Users\Mapper($this->container->get('db')))->isActive($this->userId)) {
            $this->container->get('logger')->info("User #{$this->userId} is not active anymore: signed out");
            $this->userId = null;
            $this->isLogged = false;
            $signedOut = true;
            if ($permission !== Acl::PRIVILEGE_GUEST) {
                //--- 401 for the API, the login page for the views (Core\App), the login cookie cleared
                throw new AuthorizationException('The account is not active anymore');
            }
        }

        if ($this->userId) {
            $mapper = new \Roles\Mapper($this->container->get('db'));
            $this->roles = $mapper->getByUserId($this->userId);
        }

        if ($permission === Acl::PRIVILEGE_GUEST) {
            $this->container->get('logger')->debug('Guest allowed on ' . $route->getPattern());

            if ($signedOut) {
                //--- As a guest, and the login cookie cleared: not cached, it was sent with a cookie
                return Session::clear($handler->handle($request))
                    ->withHeader('Cache-Control', CacheControl::PRIVATE_NO_STORE)
                    ->withHeader('Vary', 'Cookie');
            }

            if (!$this->isLogged) {
                //--- The page differs once logged in (menu): the cache must know it depends on the cookies. A route
                //--- may set its own (f.e. a redirect a release changes: not cached)
                $response = $handler->handle($request);
                if (!$response->hasHeader('Cache-Control')) {
                    $response = $response->withHeader('Cache-Control', CacheControl::public(Settings::getInstance()->http_cache->max_age));
                }

                return $response->withHeader('Vary', 'Cookie');
            }

            //--- Logged in: the menu (teams, organizations...) is personalized, nothing is cached; who, for the routes
            //--- that keep a choice in their profile (f.e. the theme: Users\ApiController::patch_current())
            return $handler->handle($request->withAttribute('loggedUserId', $this->userId))
                ->withHeader('Cache-Control', CacheControl::PRIVATE_NO_STORE)
                ->withHeader('Vary', 'Cookie');
        }

        if (!$this->isLogged && $permission !== Acl::PRIVILEGE_GUEST_LOCAL) {
            $this->container->get('logger')->info('Token is not present and resource is protected: Unauthorized');
            throw new Unauthorized('Resource is protected and not logged in');
        }

        $this->container->set('loggedUserId', $this->userId);
        $resource = $request->getAttribute('resource');
        if ($resource === null && $permission === Acl::PRIVILEGE_GUEST_LOCAL) {
            //--- Not under /api or /views (f.e. /backdoor/*): no resource found from the URI
            $resource = new GenericResource(Acl::RESOURCE_NULL);
        }
        $bl = $this->check($resource, $permission);
        if (!$bl) {
            $this->container->get('logger')->info('Token is present and resource is protected but ACL fails');
            throw new Forbidden('Resource is not allowed for the logged in user: ' . $permission . ' requested.');
        }

        //--- Protected page: make sure it is not stored/cached, wherever the token comes from (header or cookie)
        return $handler
            ->handle($request->withAttribute('loggedUserId', $this->userId))
            ->withHeader('Cache-Control', CacheControl::PRIVATE_NO_STORE);
    }

    /**
     * Check for all the roles the user have, if at least one works
     *
     * @param ResourceInterface|null $resource
     * @param string $privilege
     *
     * @return bool
     */
    private function check(?ResourceInterface $resource = null, string $privilege = ''): bool
    {
        $acl = new \Auth\Acl();

        if ($this->roles === null) {
            trigger_error(__METHOD__ . "({$resource?->getResourceId()}, $privilege): check for Guest", E_USER_NOTICE);
            return $acl->isAllowed(Acl::ROLE_GUEST, $resource, $privilege);
        }

        /** @var RoleInterface $role */
        foreach ($this->roles as $role) {
            if ($acl->isAllowed($role, $resource, $privilege)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Return whether the user is logged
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
     * Has the user this role?
     * @param string $role One of {@see Acl::ROLES}
     * @return bool
     */
    public function hasRole(string $role): bool
    {
        if ($this->roles === null) {
            return false;
        }
        return $this->roles->has($role);
    }

}