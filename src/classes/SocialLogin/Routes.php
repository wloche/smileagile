<?php
/**
 * Implements the routes for the social login
 *
 * @package SocialLogin
 */
declare(strict_types=1);

namespace SocialLogin;

use Auth\Acl;
use Auth\Permission;
use Core\Routes\Abstracts;
use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for the social login: sign in, sign up, link and unlink a provider's account
 *
 * @package SocialLogin
 */
class Routes extends Abstracts
{

    /** A provider's name in the routes */
    private const string PROVIDER = '{provider:[a-z]+}';

    /** @inheritDoc */
    public static function views(RouteCollectorProxy $group): void
    {
        /* @uses ViewsController::start() The controller reads the login cookie itself (link from My Profile) */
        Permission::set(
            $group->get('/users/auth/' . self::PROVIDER, ViewsController::class . ':start'),
            Acl::PRIVILEGE_GUEST
        );

        /* @uses ViewsController::callback() POST: providers answering with a form (response_mode=form_post) */
        Permission::set(
            $group->map(['GET', 'POST'], '/users/auth/' . self::PROVIDER . '/callback', ViewsController::class . ':callback'),
            Acl::PRIVILEGE_GUEST
        );
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
        /* @uses ApiController::unlink() */
        Permission::set(
            $group->delete('/users/current/identities/' . self::PROVIDER, ApiController::class . ':unlink'),
            'users.canUpdateOwn'
        );
    }

}
