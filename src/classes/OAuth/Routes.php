<?php
/**
 * Implements the routes for OAuth
 *
 * @package OAuth
 */
declare(strict_types=1);

namespace OAuth;

use Auth\Acl;
use Core\Routes\Abstracts;
use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for OAuth (#926): all public, at the root of the site as the specifications expect
 *
 * @package OAuth
 */
class Routes extends Abstracts
{

    /** @inheritDoc */
    public static function views(RouteCollectorProxy $group): void
    {
        /* @uses Controller::protectedResource() */
        $group->get('/.well-known/oauth-protected-resource', Controller::class . ':protectedResource')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        $group->get('/.well-known/oauth-protected-resource/mcp', Controller::class . ':protectedResource')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

        /* @uses Controller::authorizationServer() */
        $group->get('/.well-known/oauth-authorization-server', Controller::class . ':authorizationServer')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

        /* @uses Controller::register() */
        $group->post('/oauth/register', Controller::class . ':register')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

        /* @uses Controller::authorize() The controller reads the login cookie itself */
        $group->map(['GET', 'POST'], '/oauth/authorize', Controller::class . ':authorize')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

        /* @uses Controller::token() */
        $group->post('/oauth/token', Controller::class . ':token')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

        /* @uses Controller::preflight() Browser-based clients */
        $group->options('/{path:\.well-known/oauth-[a-z-]+(?:/mcp)?|oauth/register|oauth/token}', Controller::class . ':preflight')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
    }

}
