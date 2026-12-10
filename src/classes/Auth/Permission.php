<?php
/**
 * Class Permission
 *
 * @package Auth
 */

declare(strict_types=1);

namespace Auth;

use Slim\Interfaces\RouteInterface;
use WeakMap;

/**
 * Class Permission
 *
 * A route's permission, set where the route is registered, read by the ACL, the MCP token's middleware and the sitemap.
 * Kept beside the route rather than as its argument (`RouteInterface::setArgument()`, deprecated since Slim 4.14.1), nor
 * in a route's middleware: the app's middlewares run before a route's own, the ACL check would come first.
 * Keyed by the route itself: the apps built one after the other (the tests) don't share their permissions.
 *
 * @package Auth
 */
final class Permission
{
    /** @var WeakMap<RouteInterface, string>|null The routes' permissions */
    private static ?WeakMap $permissions = null;

    /**
     * Set a route's permission
     *
     * @param RouteInterface $route
     * @param string         $permission F.e. `teams.canReadOwn`, `Acl::PRIVILEGE_GUEST`
     * @return RouteInterface The route
     */
    public static function set(RouteInterface $route, string $permission): RouteInterface
    {
        self::$permissions ??= new WeakMap();
        self::$permissions[$route] = $permission;

        return $route;
    }

    /**
     * A route's permission: `Acl::PRIVILEGE_NONE` when it has none (refused), or no route
     *
     * @param RouteInterface|null $route
     * @return string
     */
    public static function of(?RouteInterface $route): string
    {
        if ($route === null || self::$permissions === null) {
            return Acl::PRIVILEGE_NONE;
        }

        return self::$permissions[$route] ?? Acl::PRIVILEGE_NONE;
    }
}
