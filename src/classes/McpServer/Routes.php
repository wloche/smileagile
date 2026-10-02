<?php
/**
 * Implements the routes for McpServer
 *
 * @package McpServer
 */
declare(strict_types=1);

namespace McpServer;

use Core\Routes\Abstracts;
use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for McpServer, besides /mcp itself (in Core\Routes\Root)
 *
 * @package McpServer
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
        /* @uses AccessLog\ApiController::getAll() */
        $group->get('/mcp/access-logs', AccessLog\ApiController::class . ':getAll')
            ->setArgument('permission', 'mcp.accessLogs.canRead');
    }

}
