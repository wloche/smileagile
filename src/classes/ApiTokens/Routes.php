<?php
/**
 * Implements the routes for ApiTokens
 *
 * @package ApiTokens
 */
declare(strict_types=1);

namespace ApiTokens;

use Auth\Permission;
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
        Permission::set($group->get('/users/current/tokens', ApiController::class . ':getAll'), 'users.canReadOwn');

        /* @uses ApiController::create() */
        Permission::set($group->post('/users/current/tokens', ApiController::class . ':create'), 'users.canUpdateOwn');

        /* @uses ApiController::renew() */
        Permission::set(
            $group->post('/users/current/tokens/{id:[0-9]+}/renew', ApiController::class . ':renew'),
            'users.canUpdateOwn'
        );

        /* @uses ApiController::revoke() */
        Permission::set(
            $group->delete('/users/current/tokens/{id:[0-9]+}', ApiController::class . ':revoke'),
            'users.canUpdateOwn'
        );
    }

}
