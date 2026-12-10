<?php
/**
 * Implements the routes for Root
 *
 * @package Core\Routes
 */
declare(strict_types=1);
namespace Core\Routes;

use Auth\Acl;
use Auth\Permission;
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
        Permission::set($group->get('/', GuestViewsController::class . ':home'), Acl::PRIVILEGE_GUEST);
        /* @uses GuestViewsController::sitemap() */
        Permission::set($group->get('/sitemap.xml', GuestViewsController::class . ':sitemap'), Acl::PRIVILEGE_GUEST);
        /* @uses GuestViewsController::llmsTxt() */
        Permission::set($group->get('/llms.txt', GuestViewsController::class . ':llmsTxt'), Acl::PRIVILEGE_GUEST);
        /* @uses GuestViewsController::llmsFullTxt() */
        Permission::set(
            $group->get('/llms-full.txt', GuestViewsController::class . ':llmsFullTxt'),
            Acl::PRIVILEGE_GUEST
        );
        /* @uses GuestViewsController::securityTxt() */
        Permission::set(
            $group->get('/.well-known/security.txt', GuestViewsController::class . ':securityTxt'),
            Acl::PRIVILEGE_GUEST
        );
        /* @uses GuestViewsController::skills() */
        Permission::set($group->get('/skills.zip', GuestViewsController::class . ':skills'), Acl::PRIVILEGE_GUEST);
        //--- The API's OpenAPI description: the dev stack's, generated; elsewhere, a static file built at release
        /* @uses \ApiDocs\Controller::spec() */
        Permission::set(
            $group->get('/openapi.{format:yaml|json}', \ApiDocs\Controller::class . ':spec'),
            Acl::PRIVILEGE_GUEST
        );

        //--- Chrome DevTools workspace, DEV only
        if (Env::isDev()) {
            /* @uses DevToolsController::workspace() */
            Permission::set(
                $group->get('/.well-known/appspecific/com.chrome.devtools.json', DevToolsController::class . ':workspace'),
                Acl::PRIVILEGE_GUEST
            );

            //--- Fake OpenID Connect provider: the social login without a real provider
            /* @uses \DevTools\OidcViewsController::authorize() */
            Permission::set(
                $group->map(['GET', 'POST'], '/dev/oidc/authorize', \DevTools\OidcViewsController::class . ':authorize'),
                Acl::PRIVILEGE_GUEST
            );
            /* @uses \DevTools\OidcApiController::token() */
            Permission::set(
                $group->post('/dev/oidc/token', \DevTools\OidcApiController::class . ':token'),
                Acl::PRIVILEGE_GUEST
            );
            /* @uses \DevTools\OidcApiController::jwks() */
            Permission::set(
                $group->get('/dev/oidc/jwks', \DevTools\OidcApiController::class . ':jwks'),
                Acl::PRIVILEGE_GUEST
            );
        }
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
        /* @uses HealthApiController::health() */
        Permission::set($group->get('/health', HealthApiController::class . ':health'), Acl::PRIVILEGE_GUEST);

        //*** MCP server: JWT required, as for the other protected routes ***//
        /* @uses McpController::handle() */
        Permission::set($group->map(['GET', 'POST', 'DELETE'], '/mcp', McpController::class . ':handle'), 'mcp.canUse');

        //*** Backdoor ***//
        /* @uses UsersApiController::password() */
        Permission::set(
            $group->post('/backdoor/password', UsersApiController::class . ':password'),
            Acl::PRIVILEGE_GUEST_LOCAL
        );

        //*** Backdoor#2 ***//
        /* @uses HealthApiController::info() */
        Permission::set(
            $group->get('/backdoor/info', HealthApiController::class . ':info'),
            Acl::PRIVILEGE_GUEST_LOCAL
        );
    }

}