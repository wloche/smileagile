<?php
/**
 * Implements the routes for ApiTokens
 *
 * @package ApiTokens
 */
declare(strict_types=1);

namespace ApiTokens;

use Core\Routes\Abstracts;
use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for ApiTokens: the personal access tokens of the logged in user
 *
 * @package ApiTokens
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
        /* @uses ApiController::getAll() */
        $group->get('/users/current/tokens', ApiController::class . ':getAll')
            ->setArgument('permission', 'users.canReadOwn');

        /* @uses ApiController::create() */
        $group->post('/users/current/tokens', ApiController::class . ':create')
            ->setArgument('permission', 'users.canUpdateOwn');

        /* @uses ApiController::renew() */
        $group->post('/users/current/tokens/{id:[0-9]+}/renew', ApiController::class . ':renew')
            ->setArgument('permission', 'users.canUpdateOwn');

        /* @uses ApiController::revoke() */
        $group->delete('/users/current/tokens/{id:[0-9]+}', ApiController::class . ':revoke')
            ->setArgument('permission', 'users.canUpdateOwn');
    }

}
