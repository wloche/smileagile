<?php
/**
 * Implements the routes for Tokens
 *
 * @package Tokens
 */
declare(strict_types=1);
namespace Tokens;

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
        $group->get('/teams/{id:[0-9]+}/token', ApiController::class . ':getForTeam')
            ->setArgument('permission', 'teams.canUpdateOwn');

        /* @uses ApiController::createForTeam() */
        $group->post('/teams/{id:[0-9]+}/token', ApiController::class . ':createForTeam')
            ->setArgument('permission', 'teams.canUpdateOwn');

        /* @uses ApiController::revokeForTeam() */
        $group->delete('/teams/{id:[0-9]+}/token', ApiController::class . ':revokeForTeam')
            ->setArgument('permission', 'teams.canUpdateOwn');

        /* @uses ApiController::getForOrganization() */
        $group->get('/organizations/{id:[0-9]+}/token', ApiController::class . ':getForOrganization')
            ->setArgument('permission', 'organizations.canUpdateOwn');

        /* @uses ApiController::createForOrganization() */
        $group->post('/organizations/{id:[0-9]+}/token', ApiController::class . ':createForOrganization')
            ->setArgument('permission', 'organizations.canUpdateOwn');

        /* @uses ApiController::revokeForOrganization() */
        $group->delete('/organizations/{id:[0-9]+}/token', ApiController::class . ':revokeForOrganization')
            ->setArgument('permission', 'organizations.canUpdateOwn');
    }

}