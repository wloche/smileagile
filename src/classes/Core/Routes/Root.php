<?php
/**
 * Implements the routes for Root
 *
 * @package Core\Routes
 */
declare(strict_types=1);
namespace Core\Routes;

use Auth\Acl;
use Core\Env;
use DevTools\Controller   as DevToolsController;
use Guest\ViewsController as GuestViewsController;
use Health\Controller     as HealthApiController;
use McpServer\Controller  as McpController;
use Users\ApiController   as UsersApiController;

use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for Root
 *
 * @package Core\Routes
 */
class Root extends Abstracts
{

    /** @inheritDoc */
    public static function views(RouteCollectorProxy $group): void
    {
        /* @uses GuestViewsController::home() */
        $group->get('/', GuestViewsController::class . ':home')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

        //--- Chrome DevTools workspace, DEV only
        if (Env::isDev()) {
            /* @uses DevToolsController::workspace() */
            $group->get('/.well-known/appspecific/com.chrome.devtools.json', DevToolsController::class . ':workspace')
                ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        }
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
        /* @uses HealthApiController::health() */
        $group->get('/health', HealthApiController::class . ':health')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

        //*** MCP server (spike #920): JWT required, as for the other protected routes ***//
        /* @uses McpController::handle() */
        $group->map(['GET', 'POST', 'DELETE'], '/mcp', McpController::class . ':handle')
            ->setArgument('permission', Acl::PRIVILEGE_MCP);

        //*** Backdoor ***//
        /* @uses UsersApiController::password() */
        $group->post('/backdoor/password', UsersApiController::class . ':password')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST_LOCAL);

        //*** Backdoor#2 ***//
        /* @uses HealthApiController::info() */
        $group->get('/backdoor/info', HealthApiController::class . ':info')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST_LOCAL);
    }

}