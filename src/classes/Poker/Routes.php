<?php
/**
 * Implements the routes for Poker
 *
 * @package Poker
 */
declare(strict_types=1);
namespace Poker;

use Auth\Acl;
use Core\Routes\Abstracts;
use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for Poker
 *
 * @package Poker
 */
class Routes extends Abstracts
{

    /** @inheritDoc */
    public static function views(RouteCollectorProxy $group): void
    {
        //--- Guests
        /* @uses GuestViewsController::pricing() */
        $group->get('/poker', ViewsController::class . ':init')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        //--- Guests
        /* @uses GuestViewsController::pricing() */
        $group->get('/poker/room/{room_uuid}', ViewsController::class . ':room')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
    }

}