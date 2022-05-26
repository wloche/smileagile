<?php
/**
 * Implements the routes for Settings
 *
 * @package Settings
 */
declare(strict_types=1);
namespace Settings;

use Core\Routes\Abstracts;
use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for Settings
 *
 * @package Settings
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
        $group->get('/settings', ApiController::class . ':getAll')
            ->setArgument('permission', 'settings.canRead');
        /* @uses ApiController::getOne() */
        $group->get('/settings/{id:[0-9]+}', ApiController::class . ':getOne')
            ->setArgument('permission', 'settings.canRead');
        /* @uses ApiController::getByDomain() */
        $group->get('/settings/{domain:[a-z_\-]+}', ApiController::class . ':getByDomain')
            ->setArgument('permission', 'settings.canRead');
        /* @uses ApiController::getByDomainKey() */
        $group->get('/settings/{domain:env}/{key:is_under_maintenance}', ApiController::class . ':getByDomainKey')
            ->setArgument('permission', \Auth\Acl::PRIVILEGE_GUEST_LOCAL);
        $group->get('/settings/{domain:database}/{key:version}', ApiController::class . ':getByDomainKey')
            ->setArgument('permission', \Auth\Acl::PRIVILEGE_GUEST_LOCAL);
        /* @uses ApiController::patchByDomainKey() */
        $group->patch('/settings/{domain:env}/{key:is_under_maintenance}', ApiController::class . ':patchByDomainKey')
            ->setArgument('permission', \Auth\Acl::PRIVILEGE_GUEST_LOCAL);
        /* @uses ApiController::getByDomainKey() */
        $group->get('/settings/{domain:[a-z_\-]+}/{key:[a-z_\-]+}', ApiController::class . ':getByDomainKey')
            ->setArgument('permission', 'settings.canRead');

        /* @uses ApiController::create() */
        $group->post('/settings', ApiController::class . ':create')
            ->setArgument('permission', 'settings.canCreate');

        /* @uses ApiController::update() */
        $group->put('/settings/{id:[0-9]+}', ApiController::class . ':update')
            ->setArgument('permission', 'settings.canUpdate');

        /* @uses ApiController::delete() */
        $group->delete('/settings/{id:[0-9]+}', ApiController::class . ':delete')
            ->setArgument('permission', 'settings.canDelete');
    }

}