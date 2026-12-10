<?php
/**
 * Implements the routes for Organizations
 *
 * @package Core\Routes
 */
declare(strict_types=1);
namespace Core\Routes;

use Auth\Permission;
use Organizations\ChartViewsController as OrganizationsChartViewsController;
use Organizations\ViewsController      as OrganizationsViewsController;
use Organizations\ApiController        as OrganizationsApiController;

use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for Organizations
 *
 * @package Core\Routes
 */
class Organizations extends Abstracts
{

    /** @inheritDoc */
    public static function views(RouteCollectorProxy $group): void
    {
        //- List
        /* @uses OrganizationsViewsController::getAll() */
        Permission::set(
            $group->get('/organizations', OrganizationsViewsController::class . ':getAll'),
            'organizations.canReadOwn'
        );
        /* @uses OrganizationsViewsController::formNew() */
        Permission::set(
            $group->get('/organizations/new', OrganizationsViewsController::class . ':formNew'),
            'organizations.canCreateOwn'
        );
        /* @uses OrganizationsViewsController::form() */
        Permission::set(
            $group->get('/organizations/{id:[0-9]+}', OrganizationsViewsController::class . ':form'),
            'organizations.canUpdateOwn'
        );

        //- Morale
        /* @uses OrganizationsViewsController::morale() */
        Permission::set(
            $group->get('/organizations/{id:[0-9]+}/morale', OrganizationsViewsController::class . ':morale'),
            'organizations.canReadOwn'
        );

        //- Chart
        /* @uses OrganizationsChartViewsController::draw() */
        Permission::set(
            $group->get('/organizations/{id:[0-9]+}/chart', OrganizationsChartViewsController::class . ':draw'),
            'organizations.canReadOwn'
        );
        /* @uses OrganizationsChartViewsController::drawByToken() */
        Permission::set(
            $group->get('/organizations/{id:[0-9]+}/chart/token/{token}', OrganizationsChartViewsController::class . ':drawByToken'),
            \Auth\Acl::PRIVILEGE_GUEST
        );
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
        /* @uses OrganizationsApiController::getAll() */
        Permission::set(
            $group->get('/organizations', OrganizationsApiController::class . ':getAll'),
            'organizations.canReadOwn'
        );
        /* @uses OrganizationsApiController::getOne() */
        Permission::set(
            $group->get('/organizations/{id:[0-9]+}', OrganizationsApiController::class . ':getOne'),
            'organizations.canReadOwn'
        );
        /* @uses OrganizationsApiController::getTeams() */
        Permission::set(
            $group->get('/organizations/{id:[0-9]+}/teams', OrganizationsApiController::class . ':getTeams'),
            'organizations.canReadOwn'
        );

        /* @uses OrganizationsApiController::create() */
        Permission::set(
            $group->post('/organizations', OrganizationsApiController::class . ':create'),
            'organizations.canCreateOwn'
        );
        /* @uses OrganizationsApiController::update() */
        Permission::set(
            $group->put('/organizations/{id:[0-9]+}', OrganizationsApiController::class . ':update'),
            'organizations.canUpdateOwn'
        );
        /* @uses OrganizationsApiController::delete() */
        Permission::set(
            $group->delete('/organizations/{id:[0-9]+}', OrganizationsApiController::class . ':delete'),
            'organizations.canDeleteOwn'
        );
        /* @uses OrganizationsApiController::addTeam() */
        Permission::set(
            $group->post('/organizations/{id:[0-9]+}/teams', OrganizationsApiController::class . ':addTeam'),
            'organizations.canUpdateOwn'
        );
    }

}