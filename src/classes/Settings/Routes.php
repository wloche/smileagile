<?php
/**
 * Implements the routes for Settings
 *
 * @package Settings
 */
declare(strict_types=1);
namespace Settings;

use Auth\Permission;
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
        Permission::set($group->get('/settings', ApiController::class . ':getAll'), 'settings.canRead');
        /* @uses ApiController::getOne() */
        Permission::set($group->get('/settings/{id:[0-9]+}', ApiController::class . ':getOne'), 'settings.canRead');
        /* @uses ApiController::getByDomain() */
        Permission::set(
            $group->get('/settings/{domain:[a-z_\-]+}', ApiController::class . ':getByDomain'),
            'settings.canRead'
        );
        /* @uses ApiController::getByDomainKey() */
        Permission::set(
            $group->get('/settings/{domain:env}/{key:is_under_maintenance}', ApiController::class . ':getByDomainKey'),
            \Auth\Acl::PRIVILEGE_GUEST_LOCAL
        );
        Permission::set(
            $group->get('/settings/{domain:database}/{key:version}', ApiController::class . ':getByDomainKey'),
            \Auth\Acl::PRIVILEGE_GUEST_LOCAL
        );
        /* @uses ApiController::patchByDomainKey() */
        Permission::set(
            $group->patch('/settings/{domain:env}/{key:is_under_maintenance}', ApiController::class . ':patchByDomainKey'),
            \Auth\Acl::PRIVILEGE_GUEST_LOCAL
        );
        /* @uses ApiController::getByDomainKey() */
        Permission::set(
            $group->get('/settings/{domain:[a-z_\-]+}/{key:[a-z_\-]+}', ApiController::class . ':getByDomainKey'),
            'settings.canRead'
        );

        /* @uses ApiController::create() */
        Permission::set($group->post('/settings', ApiController::class . ':create'), 'settings.canCreate');

        /* @uses ApiController::update() */
        Permission::set($group->put('/settings/{id:[0-9]+}', ApiController::class . ':update'), 'settings.canUpdate');

        /* @uses ApiController::delete() */
        Permission::set(
            $group->delete('/settings/{id:[0-9]+}', ApiController::class . ':delete'),
            'settings.canDelete'
        );
    }

}