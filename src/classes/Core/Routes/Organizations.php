<?php
/**
 * Implements the routes for Organizations
 *
 * @package Core\Routes
 */
declare(strict_types=1);
namespace Core\Routes;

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
        $group->get('/organizations', OrganizationsViewsController::class . ':getAll')
            ->setArgument('permission', 'organizations.canReadOwn');
        /* @uses OrganizationsViewsController::form() */
        $group->get('/organizations/new', OrganizationsViewsController::class . ':form')
            ->setArgument('permission', 'organizations.canCreateOwn')
            ->setArgument('operation', 'new');
        /* @uses OrganizationsViewsController::form() */
        $group->get('/organizations/{id:[0-9]+}', OrganizationsViewsController::class . ':form')
            ->setArgument('permission', 'organizations.canUpdateOwn');

        //- Morale
        /* @uses OrganizationsViewsController::morale() */
        $group->get('/organizations/{id:[0-9]+}/morale', OrganizationsViewsController::class . ':morale')
            ->setArgument('permission', 'organizations.canReadOwn');

        //- Chart
        /* @uses OrganizationsChartViewsController::draw() */
        $group->get('/organizations/{id:[0-9]+}/chart', OrganizationsChartViewsController::class . ':draw')
            ->setArgument('permission', 'organizations.canReadOwn');
        /* @uses OrganizationsChartViewsController::drawByToken() */
        $group->get('/organizations/{id:[0-9]+}/chart/token/{token}', OrganizationsChartViewsController::class . ':drawByToken')
            ->setArgument('permission', \Auth\Acl::PRIVILEGE_GUEST);
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
        /* @uses OrganizationsApiController::getAll() */
        $group->get('/organizations', OrganizationsApiController::class . ':getAll')
            ->setArgument('permission', 'organizations.canReadOwn');
        /* @uses OrganizationsApiController::getOne() */
        $group->get('/organizations/{id:[0-9]+}', OrganizationsApiController::class . ':getOne')
            ->setArgument('permission', 'organizations.canReadOwn');
        /* @uses OrganizationsApiController::getTeams() */
        $group->get('/organizations/{id:[0-9]+}/teams', OrganizationsApiController::class . ':getTeams')
            ->setArgument('permission', 'organizations.canReadOwn');

        /* @uses OrganizationsApiController::create() */
        $group->post('/organizations', OrganizationsApiController::class . ':create')
            ->setArgument('permission', 'organizations.canCreateOwn');
        /* @uses OrganizationsApiController::update() */
        $group->put('/organizations/{id:[0-9]+}', OrganizationsApiController::class . ':update')
            ->setArgument('permission', 'organizations.canUpdateOwn');
        /* @uses OrganizationsApiController::delete() */
        $group->delete('/organizations/{id:[0-9]+}', OrganizationsApiController::class . ':delete')
            ->setArgument('permission', 'organizations.canDeleteOwn');
        /* @uses OrganizationsApiController::addTeam() */
        $group->post('/organizations/{id:[0-9]+}/teams', OrganizationsApiController::class . ':addTeam')
            ->setArgument('permission', 'organizations.canUpdateOwn');
    }

}