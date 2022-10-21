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

    }

}