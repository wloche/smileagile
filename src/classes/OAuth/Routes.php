<?php
/**
 * Implements the routes for OAuth
 *
 * @package OAuth
 */
declare(strict_types=1);

namespace OAuth;

use Auth\Acl;
use Auth\Permission;
use Core\Routes\Abstracts;
use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for OAuth: all public, at the root of the site as the specifications expect
 *
 * @package OAuth
 */
class Routes extends Abstracts
{

    /** @inheritDoc */
    public static function views(RouteCollectorProxy $group): void
    {
        /* @uses Controller::protectedResource() */
        Permission::set(
            $group->get('/.well-known/oauth-protected-resource', Controller::class . ':protectedResource'),
            Acl::PRIVILEGE_GUEST
        );
        Permission::set(
            $group->get('/.well-known/oauth-protected-resource/mcp', Controller::class . ':protectedResource'),
            Acl::PRIVILEGE_GUEST
        );

        /* @uses Controller::authorizationServer() */
        Permission::set(
            $group->get('/.well-known/oauth-authorization-server', Controller::class . ':authorizationServer'),
            Acl::PRIVILEGE_GUEST
        );

        /* @uses Controller::register() */
        Permission::set($group->post('/oauth/register', Controller::class . ':register'), Acl::PRIVILEGE_GUEST);

        /* @uses Controller::authorize() The controller reads the login cookie itself */
        Permission::set(
            $group->map(['GET', 'POST'], '/oauth/authorize', Controller::class . ':authorize'),
            Acl::PRIVILEGE_GUEST
        );

        /* @uses Controller::token() */
        Permission::set($group->post('/oauth/token', Controller::class . ':token'), Acl::PRIVILEGE_GUEST);

        /* @uses Controller::preflight() Browser-based clients */
        Permission::set(
            $group->options('/{path:\.well-known/oauth-[a-z-]+(?:/mcp)?|oauth/register|oauth/token}', Controller::class . ':preflight'),
            Acl::PRIVILEGE_GUEST
        );
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
    }

}
