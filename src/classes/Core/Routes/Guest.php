<?php
/**
 * Implements the routes for Guest
 *
 * @package Core\Routes
 */
declare(strict_types=1);
namespace Core\Routes;

use Auth\Acl;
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
        $group->get('/guest/pricing', GuestViewsController::class . ':pricing')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses GuestViewsController::about() */
        $group->get('/guest/about', GuestViewsController::class . ':about')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses GuestViewsController::documentation() */
        $group->get('/guest/documentation', GuestViewsController::class . ':documentation')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST)
            ->setName('guest.documentation');
        /* @uses GuestViewsController::smStepByStep() */
        $group->get('/guest/documentation/ScrumMaster-StepByStep', GuestViewsController::class . ':smStepByStep')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST)
            ->setName('guest.smStepByStep');
        /* @uses GuestViewsController::mcpStepByStep() */
        $group->get('/guest/documentation/MCP-StepByStep', GuestViewsController::class . ':mcpStepByStep')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST)
            ->setName('guest.mcpStepByStep');
        /* @uses GuestViewsController::skillsStepByStep() */
        $group->get('/guest/documentation/Skills-StepByStep', GuestViewsController::class . ':skillsStepByStep')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST)
            ->setName('guest.skillsStepByStep');
        /* @uses GuestViewsController::apiReference() */
        $group->get('/guest/documentation/API', GuestViewsController::class . ':apiReference')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST)
            ->setName('guest.apiReference');
        /* @uses GuestViewsController::faq() */
        $group->get('/guest/faq', GuestViewsController::class . ':faq')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST)
            ->setName('guest.faq');
        /* @uses GuestViewsController::privacy() */
        $group->get('/guest/privacy', GuestViewsController::class . ':privacy')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST)
            ->setName('guest.privacy');
        /* @uses GuestViewsController::terms() */
        $group->get('/guest/terms', GuestViewsController::class . ':terms')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST)
            ->setName('guest.terms');
        /* @uses GuestViewsController::contact() */
        $group->get('/guest/contact', GuestViewsController::class . ':contact')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses GuestViewsController::changelog() */
        $group->get('/guest/changelog', GuestViewsController::class . ':changelog')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST)
            ->setName('guest.changelog');
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
    }

}