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
use Auth\Permission;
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
        Permission::set(
            $group->get('/users/auth', UsersViewsController::class . ':auth')
                ->setName('users.login'),
            Acl::PRIVILEGE_GUEST
        );
        /* @uses \Users\ViewsController::forgottenPassword() */
        Permission::set(
            $group->get('/users/forgotten-password', UsersViewsController::class . ':forgottenPassword')
                ->setName('users.forgotten-password'),
            Acl::PRIVILEGE_GUEST
        );
        /* @uses \Users\ViewsController::resetPassword() */
        Permission::set(
            $group->get('/users/reset-password/{user_uuid}', UsersViewsController::class . ':resetPassword')
                ->setName('users.reset-password'),
            Acl::PRIVILEGE_GUEST
        );
        /* @uses \Users\ViewsController::signup() */
        Permission::set($group->get('/users/signup', UsersViewsController::class . ':signup'), Acl::PRIVILEGE_GUEST);
        /* @uses \Users\ViewsController::accountWorkflow() */
        Permission::set(
            $group->get('/users/account-workflow/{user_uuid}', UsersViewsController::class . ':accountWorkflow'),
            Acl::PRIVILEGE_GUEST
        );

        //--- Logged Users
        /* @uses \Users\ViewsController::current() */
        Permission::set($group->get('/users/current', UsersViewsController::class . ':current'), 'users.canReadOwn');

        //--- Users Admin
        /* @uses \Users\ViewsController::getAll() */
        Permission::set($group->get('/users', UsersViewsController::class . ':getAll'), 'users.canReadAny');
        /* @uses \Users\ViewsController::update() */
        Permission::set(
            $group->get('/users/{user_id:[0-9]+}', UsersViewsController::class . ':update'),
            'users.canUpdateAny'
        );
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
        //--- Guest
        /* @uses \Users\ApiController::auth() */
        Permission::set($group->post('/users/auth', UsersApiController::class . ':auth'), Acl::PRIVILEGE_GUEST);
        /* @uses \Users\ApiController::logout() */
        Permission::set($group->delete('/users/auth', UsersApiController::class . ':logout'), Acl::PRIVILEGE_GUEST);
        /* @uses \Users\ApiController::create() */
        Permission::set($group->post('/users', UsersApiController::class . ':create'), Acl::PRIVILEGE_GUEST);
        /* @uses \Users\ApiController::emailValidation() */
        Permission::set(
            $group->post('/users/email-validation', UsersApiController::class . ':emailValidation'),
            Acl::PRIVILEGE_GUEST
        );
        /* @uses \Users\ApiController::resendEmailValidation() */
        Permission::set(
            $group->post('/users/email-validation/resend', UsersApiController::class . ':resendEmailValidation'),
            Acl::PRIVILEGE_GUEST
        );

        /* @uses \Users\ApiController::resetPassword() */
        Permission::set(
            $group->post('/users/reset-password/{user_uuid}', UsersApiController::class . ':resetPassword'),
            Acl::PRIVILEGE_GUEST
        );

        /* @uses \Users\ApiController::forgottenPassword() */
        Permission::set(
            $group->post('/users/forgotten-password', UsersApiController::class . ':forgottenPassword'),
            Acl::PRIVILEGE_GUEST
        );

        /* @uses \Users\ApiController::setPassword() */
        Permission::set(
            $group->patch('/users/{user_id:[0-9]+}/password', UsersApiController::class . ':setPassword'),
            Acl::PRIVILEGE_GUEST_LOCAL
        );

        //--- Logged Users
        /* @uses \Users\ApiController::update_current() */
        Permission::set(
            $group->put('/users/current', UsersApiController::class . ':update_current'),
            'users.canUpdateOwn'
        );

        /* @uses \Users\ApiController::delete_current() */
        Permission::set(
            $group->delete('/users/current', UsersApiController::class . ':delete_current'),
            'users.canDeleteOwn'
        );

        //--- Anonymous
        /* @uses \Users\ApiController::patch_current() */
        Permission::set(
            $group->patch('/users/current', UsersApiController::class . ':patch_current'),
            Acl::PRIVILEGE_GUEST
        );

        //--- Users Admin
        /* @uses \Users\ApiController::delete() */
        Permission::set(
            $group->delete('/users/{user_id:[0-9]+}', UsersApiController::class . ':delete'),
            'users.canDeleteAny'
        );
        /* @uses \Users\ApiController::update() */
        Permission::set(
            $group->put('/users/{user_id:[0-9]+}', UsersApiController::class . ':update'),
            'users.canUpdateAny'
        );
        /* @uses \Users\ApiController::patch() */
        Permission::set(
            $group->patch('/users/{user_id:[0-9]+}', UsersApiController::class . ':patch'),
            'users.canUpdateAny'
        );
    }

}