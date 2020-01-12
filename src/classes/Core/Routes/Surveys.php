<?php
/**
 * Implements the routes for Surveys
 *
 * @package Core\Routes
 */
declare(strict_types=1);
namespace Core\Routes;

use Votes\ViewsController   as VotesViewsController;

use Auth\Acl;
use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for Surveys
 *
 * @package Core\Routes
 */
class Surveys extends Abstracts
{

    /** @inheritDoc */
    public static function views(RouteCollectorProxy $group): void
    {
        //- Votes
        /* @uses VotesViewsController::form() */
        $group->get('/surveys/{survey_uuid}/votes', VotesViewsController::class . ':form')
            ->setArgument('permission', Acl::PRIVILEGE_NONE);
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
    }

}