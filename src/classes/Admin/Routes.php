<?php
/**
 * Implements the routes for Admin
 *
 * @package Admin
 */
declare(strict_types=1);
namespace Admin;

use Auth\Permission;
use Core\Routes\Abstracts;
use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for Admin
 *
 * @package Admin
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
        //- locales
        /* @uses TeamsApiController::getAll() */
        Permission::set($group->get('/locales', ApiController::class . ':getLocales'), 'locales.canRead');

        //- The directory reviewer's data: its copy of the demo reset
        /* @uses ApiController::resetDirectoryReviewer() */
        Permission::set(
            $group->post('/admin/directory-reviewer/reset', ApiController::class . ':resetDirectoryReviewer'),
            'directoryReviewer.canReset'
        );

        //- The confidential OAuth clients (f.e. Gemini Enterprise's): their secret shown once
        /* @uses OAuthClientsApiController::getAll() */
        Permission::set(
            $group->get('/admin/oauth-clients', OAuthClientsApiController::class . ':getAll'),
            'oauthClients.canManage'
        );
        /* @uses OAuthClientsApiController::create() */
        Permission::set(
            $group->post('/admin/oauth-clients', OAuthClientsApiController::class . ':create'),
            'oauthClients.canManage'
        );
        /* @uses OAuthClientsApiController::rotateSecret() */
        Permission::set(
            $group->post('/admin/oauth-clients/{client_id:[0-9a-f]{32}}/secret', OAuthClientsApiController::class . ':rotateSecret'),
            'oauthClients.canManage'
        );
        /* @uses OAuthClientsApiController::delete() */
        Permission::set(
            $group->delete('/admin/oauth-clients/{client_id:[0-9a-f]{32}}', OAuthClientsApiController::class . ':delete'),
            'oauthClients.canManage'
        );
    }

}