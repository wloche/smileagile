<?php
/**
 * Implements the routes for Guest
 *
 * @package Core\Routes
 */
declare(strict_types=1);
namespace Core\Routes;

use Auth\Acl;
use Auth\Permission;
use Guest\ViewsController as GuestViewsController;

use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for Guest
 *
 * @package Core\Routes
 */
class Guest extends Abstracts
{

    /** @inheritDoc */
    public static function views(RouteCollectorProxy $group): void
    {
        //--- Guests
        /* @uses GuestViewsController::pricing() */
        Permission::set($group->get('/guest/pricing', GuestViewsController::class . ':pricing'), Acl::PRIVILEGE_GUEST);
        /* @uses GuestViewsController::about() */
        Permission::set($group->get('/guest/about', GuestViewsController::class . ':about'), Acl::PRIVILEGE_GUEST);
        /* @uses GuestViewsController::documentation() */
        Permission::set(
            $group->get('/guest/documentation', GuestViewsController::class . ':documentation')
                ->setName('guest.documentation'),
            Acl::PRIVILEGE_GUEST
        );
        /* @uses GuestViewsController::smStepByStep() */
        Permission::set(
            $group->get('/guest/documentation/ScrumMaster-StepByStep', GuestViewsController::class . ':smStepByStep')
                ->setName('guest.smStepByStep'),
            Acl::PRIVILEGE_GUEST
        );
        /* @uses GuestViewsController::mcpStepByStep() */
        Permission::set(
            $group->get('/guest/documentation/MCP-StepByStep', GuestViewsController::class . ':mcpStepByStep')
                ->setName('guest.mcpStepByStep'),
            Acl::PRIVILEGE_GUEST
        );
        /* @uses GuestViewsController::skillsStepByStep() */
        Permission::set(
            $group->get('/guest/documentation/Skills-StepByStep', GuestViewsController::class . ':skillsStepByStep')
                ->setName('guest.skillsStepByStep'),
            Acl::PRIVILEGE_GUEST
        );
        /* @uses GuestViewsController::apiReference() */
        Permission::set(
            $group->get('/guest/documentation/API', GuestViewsController::class . ':apiReference')
                ->setName('guest.apiReference'),
            Acl::PRIVILEGE_GUEST
        );
        /* @uses GuestViewsController::faq() */
        Permission::set(
            $group->get('/guest/faq', GuestViewsController::class . ':faq')
                ->setName('guest.faq'),
            Acl::PRIVILEGE_GUEST
        );
        /* @uses GuestViewsController::privacy() */
        Permission::set(
            $group->get('/guest/privacy', GuestViewsController::class . ':privacy')
                ->setName('guest.privacy'),
            Acl::PRIVILEGE_GUEST
        );
        /* @uses GuestViewsController::terms() */
        Permission::set(
            $group->get('/guest/terms', GuestViewsController::class . ':terms')
                ->setName('guest.terms'),
            Acl::PRIVILEGE_GUEST
        );
        /* @uses GuestViewsController::contact() */
        Permission::set($group->get('/guest/contact', GuestViewsController::class . ':contact'), Acl::PRIVILEGE_GUEST);
        /* @uses GuestViewsController::changelog() */
        Permission::set(
            $group->get('/guest/changelog', GuestViewsController::class . ':changelog')
                ->setName('guest.changelog'),
            Acl::PRIVILEGE_GUEST
        );
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
    }

}