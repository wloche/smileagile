<?php
/**
 * Implements the routes for Surveys
 *
 * @package Core\Routes
 */
declare(strict_types=1);
namespace Core\Routes;

use Votes\ViewsController as VotesViewsController;
use Votes\ApiController   as VotesApiController;

use Auth\Acl;
use Auth\Permission;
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
        Permission::set(
            $group->get('/surveys/{survey_uuid}/votes', VotesViewsController::class . ':form'),
            Acl::PRIVILEGE_GUEST
        );
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
        /* @uses VotesApiController::post() */
        Permission::set(
            $group->post('/surveys/{survey_uuid}/votes', VotesApiController::class . ':post'),
            Acl::PRIVILEGE_GUEST
        );
        /* @uses VotesApiController::put() */
        Permission::set(
            $group->put('/surveys/{survey_uuid}/votes/{undo_token:[a-z0-9]{36}}', VotesApiController::class . ':put'),
            Acl::PRIVILEGE_GUEST
        );
        /* @uses VotesApiController::count() */
        Permission::set(
            $group->get('/surveys/{survey_uuid}/votes/count', VotesApiController::class . ':count'),
            Acl::PRIVILEGE_GUEST
        );
    }

}