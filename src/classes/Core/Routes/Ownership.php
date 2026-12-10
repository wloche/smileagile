<?php
/**
 * Implements the routes for Ownership
 *
 * @package Core\Routes
 */
declare(strict_types=1);
namespace Core\Routes;

use Auth\Permission;
use Ownership\ApiController as OwnershipApiController;

use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for Ownership
 *
 * @package Core\Routes
 */
class Ownership extends Abstracts
{

    /** @inheritDoc */
    public static function views(RouteCollectorProxy $group): void
    {
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
        /* @uses OwnershipApiController::getAll() */
        Permission::set(
            $group->get('/teams/{resource_id:[0-9]+}/ownership', OwnershipApiController::class . ':getAll'),
            'teams.ownership.canReadOwn'
        );
        /* @uses OwnershipApiController::getOne() */
        Permission::set(
            $group->get('/teams/{resource_id:[0-9]+}/ownership/{ownership_id}', OwnershipApiController::class . ':getOne'),
            'teams.ownership.canReadOwn'
        );

        /* @uses OwnershipApiController::create() */
        Permission::set(
            $group->post('/teams/{resource_id:[0-9]+}/ownership', OwnershipApiController::class . ':create'),
            'teams.ownership.canCreateOwn'
        );
        /* @uses OwnershipApiController::delete() */
        Permission::set(
            $group->delete('/teams/{resource_id:[0-9]+}/ownership/{ownership_id}', OwnershipApiController::class . ':delete'),
            'teams.ownership.canDeleteOwn'
        );
        /* @uses OwnershipApiController::patch() */
        Permission::set(
            $group->patch('/teams/{resource_id:[0-9]+}/ownership/{ownership_id}', OwnershipApiController::class . ':patch'),
            'teams.ownership.canUpdateOwn'
        );
        /* @uses OwnershipApiController::update() */
        Permission::set(
            $group->put('/teams/{resource_id:[0-9]+}/ownership', OwnershipApiController::class . ':update'),
            'teams.ownership.canUpdateOwn'
        );
    }

}