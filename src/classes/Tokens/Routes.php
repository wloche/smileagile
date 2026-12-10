<?php
/**
 * Implements the routes for Tokens
 *
 * @package Tokens
 */
declare(strict_types=1);
namespace Tokens;

use Auth\Permission;
use Core\Routes\Abstracts;
use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for Tokens
 *
 * @package Tokens
 */
class Routes extends Abstracts
{

    /** @inheritDoc */
    public static function views(RouteCollectorProxy $group): void
    {
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
        /* @uses ApiController::getForTeam() */
        Permission::set(
            $group->get('/teams/{id:[0-9]+}/token', ApiController::class . ':getForTeam'),
            'teams.canUpdateOwn'
        );

        /* @uses ApiController::createForTeam() */
        Permission::set(
            $group->post('/teams/{id:[0-9]+}/token', ApiController::class . ':createForTeam'),
            'teams.canUpdateOwn'
        );

        /* @uses ApiController::revokeForTeam() */
        Permission::set(
            $group->delete('/teams/{id:[0-9]+}/token', ApiController::class . ':revokeForTeam'),
            'teams.canUpdateOwn'
        );

        /* @uses ApiController::getForOrganization() */
        Permission::set(
            $group->get('/organizations/{id:[0-9]+}/token', ApiController::class . ':getForOrganization'),
            'organizations.canUpdateOwn'
        );

        /* @uses ApiController::createForOrganization() */
        Permission::set(
            $group->post('/organizations/{id:[0-9]+}/token', ApiController::class . ':createForOrganization'),
            'organizations.canUpdateOwn'
        );

        /* @uses ApiController::revokeForOrganization() */
        Permission::set(
            $group->delete('/organizations/{id:[0-9]+}/token', ApiController::class . ':revokeForOrganization'),
            'organizations.canUpdateOwn'
        );
    }

}