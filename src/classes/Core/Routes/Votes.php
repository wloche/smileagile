<?php
/**
 * Implements the routes for Votes
 *
 * @package Core\Routes
 */
declare(strict_types=1);
namespace Core\Routes;

use Votes\Controller as VotesApiController;

use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for Votes
 *
 * @package Core\Routes
 */
class Votes extends Abstracts
{

    /** @inheritDoc */
    public static function views(RouteCollectorProxy $group): void
    {
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
        /* @uses VotesApiController::post() */
        $group->post('/surveys/{survey_uuid}/votes', VotesApiController::class . ':post');
        /* @uses VotesApiController::post() */
        $group->delete('/surveys/{survey_uuid}/votes', VotesApiController::class . ':deleteAll');
        /* @uses VotesApiController::count() */
        $group->get('/surveys/{survey_uuid}/votes/count', VotesApiController::class . ':count');
    }

}