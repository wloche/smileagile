<?php
/**
 * Implements the routes for Users
 *
 * @package Core\Routes
 */
declare(strict_types=1);
namespace Core\Routes;

use Users\ViewsController as UsersViewsController;
use Users\ApiController as UsersApiController;

use Auth\Acl;
use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for Users
 *
 * @package Core\Routes
 */
class Users extends Abstracts
{

    /** @inheritDoc */
    public static function views(RouteCollectorProxy $group): void
    {
        //--- Guest
        /* @uses \Users\ViewsController::auth() */
        $group->get('/users/auth', UsersViewsController::class . ':auth')
            ->setName('users.login')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses \Users\ViewsController::forgottenPassword() */
        $group->get('/users/forgotten-password', UsersViewsController::class . ':forgottenPassword')
            ->setName('users.forgotten-password')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses \Users\ViewsController::resetPassword() */
        $group->get('/users/reset-password/{user_uuid}', UsersViewsController::class . ':resetPassword')
            ->setName('users.reset-password')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses \Users\ViewsController::signup() */
        $group->get('/users/signup', UsersViewsController::class . ':signup')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses \Users\ViewsController::accountWorkflow() */
        $group->get('/users/account-workflow/{user_uuid}', UsersViewsController::class . ':accountWorkflow')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

        //--- Logged Users
        /* @uses \Users\ViewsController::current() */
        $group->get('/users/current', UsersViewsController::class . ':current')
            ->setArgument('permission', 'users.canReadOwn');

        //--- Users Admin
        /* @uses \Users\ViewsController::getAll() */
        $group->get('/users', UsersViewsController::class . ':getAll')
            ->setArgument('permission', 'users.canReadAny');
        /* @uses \Users\ViewsController::update() */
        $group->get('/users/{user_id:[0-9]+}', UsersViewsController::class . ':update')
            ->setArgument('permission', 'users.canUpdateAny');
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
        //--- Guest
        /* @uses \Users\ApiController::auth() */
        $group->post('/users/auth', UsersApiController::class . ':auth')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses \Users\ApiController::logout() */
        $group->delete('/users/auth', UsersApiController::class . ':logout')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses \Users\ApiController::create() */
        $group->post('/users', UsersApiController::class . ':create')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses \Users\ApiController::emailValidation() */
        $group->post('/users/email-validation', UsersApiController::class . ':emailValidation')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

        /* @uses \Users\ApiController::resetPassword() */
        $group->post('/users/reset-password/{user_uuid}', UsersApiController::class . ':resetPassword')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

        /* @uses \Users\ApiController::forgottenPassword() */
        $group->post('/users/forgotten-password', UsersApiController::class . ':forgottenPassword')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

        /* @uses \Users\ApiController::setPassword() */
        $group->patch('/users/{user_id:[0-9]+}/password', UsersApiController::class . ':setPassword')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST_LOCAL);

        //--- Logged Users
        /* @uses \Users\ApiController::update_current() */
        $group->put('/users/current', UsersApiController::class . ':update_current')
            ->setArgument('permission', 'users.canUpdateOwn');

        /* @uses \Users\ApiController::delete_current() */
        $group->delete('/users/current', UsersApiController::class . ':delete_current')
            ->setArgument('permission', 'users.canDeleteOwn');

        //--- Anonymous
        /* @uses \Users\ApiController::patch_current() */
        $group->patch('/users/current', UsersApiController::class . ':patch_current')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

        //--- Users Admin
        /* @uses \Users\ApiController::delete() */
        $group->delete('/users/{user_id:[0-9]+}', UsersApiController::class . ':delete')
            ->setArgument('permission', 'users.canDeleteAny');
        /* @uses \Users\ApiController::update() */
        $group->put('/users/{user_id:[0-9]+}', UsersApiController::class . ':update')
            ->setArgument('permission', 'users.canUpdateAny');
        /* @uses \Users\ApiController::patch() */
        $group->patch('/users/{user_id:[0-9]+}', UsersApiController::class . ':patch')
            ->setArgument('permission', 'users.canUpdateAny');
    }

}