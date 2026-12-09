<?php
/**
 * Implements the routes for Admin
 *
 * @package Admin
 */
declare(strict_types=1);
namespace Admin;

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
        $group->get('/locales', ApiController::class . ':getLocales')
            ->setArgument('permission', 'locales.canRead');

        //- The directory reviewer's data: its copy of the demo reset
        /* @uses ApiController::resetDirectoryReviewer() */
        $group->post('/admin/directory-reviewer/reset', ApiController::class . ':resetDirectoryReviewer')
            ->setArgument('permission', 'directoryReviewer.canReset');

        //- The confidential OAuth clients (f.e. Gemini Enterprise's): their secret shown once
        /* @uses OAuthClientsApiController::getAll() */
        $group->get('/admin/oauth-clients', OAuthClientsApiController::class . ':getAll')
            ->setArgument('permission', 'oauthClients.canManage');
        /* @uses OAuthClientsApiController::create() */
        $group->post('/admin/oauth-clients', OAuthClientsApiController::class . ':create')
            ->setArgument('permission', 'oauthClients.canManage');
        /* @uses OAuthClientsApiController::rotateSecret() */
        $group->post('/admin/oauth-clients/{client_id:[0-9a-f]{32}}/secret', OAuthClientsApiController::class . ':rotateSecret')
            ->setArgument('permission', 'oauthClients.canManage');
        /* @uses OAuthClientsApiController::delete() */
        $group->delete('/admin/oauth-clients/{client_id:[0-9a-f]{32}}', OAuthClientsApiController::class . ':delete')
            ->setArgument('permission', 'oauthClients.canManage');
    }

}