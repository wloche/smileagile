<?php
/**
 * Implements the routes for Surveys
 *
 * @package Core\Routes
 */
declare(strict_types=1);
namespace Core\Routes;

use Votes\ViewsController as VotesViewsController;
use Votes\Controller      as VotesApiController;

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
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
        /* @uses VotesApiController::post() */
        $group->post('/surveys/{survey_uuid}/votes', VotesApiController::class . ':post')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses VotesApiController::put() */
        $group->put('/surveys/{survey_uuid}/votes/{undo_token:[a-z0-9]{36}}', VotesApiController::class . ':put')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses VotesApiController::deleteAll() */
        $group->delete('/surveys/{survey_uuid}/votes', VotesApiController::class . ':deleteAll')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
        /* @uses VotesApiController::count() */
        $group->get('/surveys/{survey_uuid}/votes/count', VotesApiController::class . ':count')
            ->setArgument('permission', Acl::PRIVILEGE_GUEST);
    }

}