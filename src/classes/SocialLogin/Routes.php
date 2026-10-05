<?php
/**
 * Implements the routes for the social login
 *
 * @package SocialLogin
 */
declare(strict_types=1);

namespace SocialLogin;

use Auth\Acl;
use Core\Routes\Abstracts;
use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for the social login: sign in, sign up, link and unlink a provider's account
 *
 * @package SocialLogin
 */
class Routes extends Abstracts
{

    /** @var string A provider's name in the routes */
    private const PROVIDER = '{provider:[a-z]+}';

    /** @inheritDoc */
    public static function views(RouteCollectorProxy $group): void
    {
        /* @uses ViewsController::start() The controller reads the login cookie itself (link from My Profile) */
        $group->get('/users/auth/' . self::PROVIDER, ViewsController::class . ':start')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

        /* @uses ViewsController::callback() POST: providers answering with a form (response_mode=form_post) */
        $group->map(['GET', 'POST'], '/users/auth/' . self::PROVIDER . '/callback', ViewsController::class . ':callback')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
        /* @uses ApiController::unlink() */
        $group->delete('/users/current/identities/' . self::PROVIDER, ApiController::class . ':unlink')
            ->setArgument('permission', 'users.canUpdateOwn');
    }

}
