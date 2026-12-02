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
        /* @uses GuestViewsController::sitemap() */
        $group->get('/sitemap.xml', GuestViewsController::class . ':sitemap')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses GuestViewsController::llmsTxt() */
        $group->get('/llms.txt', GuestViewsController::class . ':llmsTxt')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses GuestViewsController::llmsFullTxt() */
        $group->get('/llms-full.txt', GuestViewsController::class . ':llmsFullTxt')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses GuestViewsController::securityTxt() */
        $group->get('/.well-known/security.txt', GuestViewsController::class . ':securityTxt')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses GuestViewsController::skills() */
        $group->get('/skills.zip', GuestViewsController::class . ':skills')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        //--- The API's OpenAPI description: the dev stack's, generated; elsewhere, a static file built at release
        /* @uses \ApiDocs\Controller::spec() */
        $group->get('/openapi.{format:yaml|json}', \ApiDocs\Controller::class . ':spec')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

        //--- Chrome DevTools workspace, DEV only
        if (Env::isDev()) {
            /* @uses DevToolsController::workspace() */
            $group->get('/.well-known/appspecific/com.chrome.devtools.json', DevToolsController::class . ':workspace')
                ->setArgument('permission', Acl::PRIVILEGE_GUEST);

            //--- Fake OpenID Connect provider: the social login without a real provider
            /* @uses \DevTools\OidcViewsController::authorize() */
            $group->map(['GET', 'POST'], '/dev/oidc/authorize', \DevTools\OidcViewsController::class . ':authorize')
                ->setArgument('permission', Acl::PRIVILEGE_GUEST);
            /* @uses \DevTools\OidcApiController::token() */
            $group->post('/dev/oidc/token', \DevTools\OidcApiController::class . ':token')
                ->setArgument('permission', Acl::PRIVILEGE_GUEST);
            /* @uses \DevTools\OidcApiController::jwks() */
            $group->get('/dev/oidc/jwks', \DevTools\OidcApiController::class . ':jwks')
                ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        }
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
        /* @uses HealthApiController::health() */
        $group->get('/health', HealthApiController::class . ':health')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);

        //*** MCP server: JWT required, as for the other protected routes ***//
        /* @uses McpController::handle() */
        $group->map(['GET', 'POST', 'DELETE'], '/mcp', McpController::class . ':handle')
            ->setArgument('permission', 'mcp.canUse');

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