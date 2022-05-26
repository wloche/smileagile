<?php
/**
 * Implements the routes for Messages
 *
 * @package Messages
 */
declare(strict_types=1);
namespace Messages;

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
        $group->get('/messages', ApiController::class . ':getAll')
            ->setArgument('permission', 'messages.canRead');
        /* @uses ApiController::getOne() */
        $group->get('/messages/{id:[0-9]+}', ApiController::class . ':getOne')
            ->setArgument('permission', 'messages.canRead');

        /* @uses ApiController::create() */
        $group->post('/messages', ApiController::class . ':create')
            ->setArgument('permission', 'messages.canCreate');
        /* @uses ApiController::send() */
        $group->post('/messages/{id:[0-9]+}/send[/{user_id:[0-9]+}]', ApiController::class . ':send')
            ->setArgument('permission', 'messages.canSend');

        /* @uses ApiController::update() */
        $group->put('/messages/{id:[0-9]+}', ApiController::class . ':update')
            ->setArgument('permission', 'messages.canUpdate');

        /* @uses ApiController::delete() */
        $group->delete('/messages/{id:[0-9]+}', ApiController::class . ':delete')
            ->setArgument('permission', 'messages.canDelete');
    }

}