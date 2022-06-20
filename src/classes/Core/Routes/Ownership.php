<?php
/**
 * Implements the routes for Ownership
 *
 * @package Core\Routes
 */
declare(strict_types=1);
namespace Core\Routes;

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
        $group->get('/teams/{resource_id:[0-9]+}/ownership', OwnershipApiController::class . ':getAll')
            ->setArgument('permission', 'teams.ownership.canReadOwn');
        /* @uses OwnershipApiController::getOne() */
        $group->get('/teams/{resource_id:[0-9]+}/ownership/{ownership_id}', OwnershipApiController::class . ':getOne')
            ->setArgument('permission', 'teams.ownership.canReadOwn');

        /* @uses OwnershipApiController::create() */
        $group->post('/teams/{resource_id:[0-9]+}/ownership', OwnershipApiController::class . ':create')
            ->setArgument('permission', 'teams.ownership.canCreateOwn');
        /* @uses OwnershipApiController::delete() */
        $group->delete('/teams/{resource_id:[0-9]+}/ownership/{ownership_id}', OwnershipApiController::class . ':delete')
            ->setArgument('permission', 'teams.ownership.canDeleteOwn');
        /* @uses OwnershipApiController::patch() */
        $group->patch('/teams/{resource_id:[0-9]+}/ownership/{ownership_id}', OwnershipApiController::class . ':patch')
            ->setArgument('permission', 'teams.ownership.canUpdateOwn');
        /* @uses OwnershipApiController::update() */
        $group->put('/teams/{resource_id:[0-9]+}/ownership', OwnershipApiController::class . ':update')
            ->setArgument('permission', 'teams.ownership.canUpdateOwn');
    }

}