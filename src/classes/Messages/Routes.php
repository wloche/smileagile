<?php
/**
 * Implements the routes for Messages
 *
 * @package Messages
 */
declare(strict_types=1);
namespace Messages;

use Auth\Permission;
use Core\Routes\Abstracts;
use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for Messages
 *
 * @package Messages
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
        Permission::set($group->get('/messages', ApiController::class . ':getAll'), 'messages.canRead');
        /* @uses ApiController::getOne() */
        Permission::set($group->get('/messages/{id:[0-9]+}', ApiController::class . ':getOne'), 'messages.canRead');

        /* @uses ApiController::create() */
        Permission::set($group->post('/messages', ApiController::class . ':create'), 'messages.canCreate');
        /* @uses ApiController::send() */
        Permission::set(
            $group->post('/messages/{id:[0-9]+}/send[/{user_id:[0-9]+}]', ApiController::class . ':send'),
            'messages.canSend'
        );

        /* @uses ApiController::update() */
        Permission::set($group->put('/messages/{id:[0-9]+}', ApiController::class . ':update'), 'messages.canUpdate');

        /* @uses ApiController::delete() */
        Permission::set(
            $group->delete('/messages/{id:[0-9]+}', ApiController::class . ':delete'),
            'messages.canDelete'
        );
    }

}