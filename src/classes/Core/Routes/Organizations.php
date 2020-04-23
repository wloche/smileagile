<?php
/**
 * Implements the routes for Organizations
 *
 * @package Core\Routes
 */
declare(strict_types=1);
namespace Core\Routes;

use Organizations\ChartController as OrganizationsChartController;
use Organizations\ViewsController as OrganizationsViewsController;
//use Organizations\ApiController as OrganizationsApiController;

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

        //- Chart
        /* @uses OrganizationsChartController::draw() */
        $group->get('/organizations/{id}/chart', OrganizationsChartController::class . ':draw')
            ->setArgument('permission', 'organizations.canReadOwn');
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
    }

}