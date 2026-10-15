<?php
/**
 * Implements the routes for Teams
 *
 * @package Teams
 */
declare(strict_types=1);
namespace Teams;

use Core\Routes\Abstracts;

use Teams\ViewsController as TeamsViewsController;
use Teams\ApiController as TeamsApiController;

use Surveys\ViewsController as SurveysViewsController;
use Surveys\Controller      as SurveysApiController;

use Votes\ViewsController as VotesViewsController;
use Charts\Controller as ChartsViewsController;

use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for Teams
 *
 * @package Teams
 */
class Routes extends Abstracts
{

    /** @inheritDoc */
    public static function views(RouteCollectorProxy $group): void
    {
        //- Teams
        /* @uses \Teams\ViewsController::getAll() */
        $group->get('/teams', TeamsViewsController::class . ':getAll')
            ->setArgument('permission', 'teams.canReadOwn');
        /* @uses \Teams\ViewsController::form() */
        $group->get('/teams/new', TeamsViewsController::class . ':form')
            ->setArgument('permission', 'teams.canCreateOwn')
            ->setArgument('operation', 'new');
        /* @uses \Teams\ViewsController::form() */
        $group->get('/teams/{team_id:[0-9]+}', TeamsViewsController::class . ':form')
            ->setArgument('permission', 'teams.canUpdateOwn');
        /* @uses \Teams\ViewsController::exportImport() */
        $group->get('/teams/{team_id:[0-9]+}/exportImport', TeamsViewsController::class . ':exportImport')
            ->setArgument('permission', 'teams.canUpdateOwn');

        //- Surveys management (hence based on the team resource to fetch the ownership)
        /* @uses \Surveys\ViewsController::form() */
        $group->get('/teams/{team_id:[0-9]+}/surveys', SurveysViewsController::class . ':form')
            ->setArgument('permission', 'teams.surveys.canCreateOwn');

        /* @uses VotesViewsController::comments() */
        $group->get('/teams/{team_id:[0-9]+}/comments', VotesViewsController::class . ':comments')
            ->setArgument('permission', 'teams.canReadOwn');

        //- Chart
        /* @uses ChartsViewsController::morale() */
        $group->get('/teams/{team_id:[0-9]+}/morale', ChartsViewsController::class . ':morale')
            ->setArgument('permission', 'teams.canReadOwn');
        /* @uses ChartsViewsController::drawByToken() */
        $group->get('/teams/{team_id:[0-9]+}/chart/token/{token}', ChartsViewsController::class . ':drawByToken')
            ->setArgument('permission', \Auth\Acl::PRIVILEGE_GUEST);
        /* @uses ChartsViewsController::draw() */
        $group->get('/teams/{team_id:[0-9]+}/chart', ChartsViewsController::class . ':draw')
            ->setArgument('permission', 'teams.canReadOwn');
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
        //- Teams
        /* @uses TeamsApiController::getAll() */
        $group->get('/teams', TeamsApiController::class . ':getAll')
            ->setArgument('permission', 'teams.canReadOwn');
        /* @uses TeamsApiController::getOne() */
        $group->get('/teams/{team_id:[0-9]+}', TeamsApiController::class . ':getOne')
            ->setArgument('permission', 'teams.canReadOwn');
        /* @uses TeamsApiController::create() */
        $group->post('/teams', TeamsApiController::class . ':create')
            ->setArgument('permission', 'teams.canCreateOwn');
        /* @uses TeamsApiController::delete() */
        $group->delete('/teams/{team_id:[0-9]+}', TeamsApiController::class . ':delete')
            ->setArgument('permission', 'teams.canDeleteOwn');
        /* @uses TeamsApiController::update() */
        $group->put('/teams/{team_id:[0-9]+}', TeamsApiController::class . ':update')
            ->setArgument('permission', 'teams.canUpdateOwn');
        /* @uses TeamsApiController::uploadPicture() */
        $group->post('/teams/{team_id:[0-9]+}/picture', TeamsApiController::class . ':uploadPicture')
            ->setArgument('permission', 'teams.canUpdateOwn');
        /* @uses TeamsApiController::exportImport() */
        $group->get('/teams/{team_id:[0-9]+}/export', TeamsApiController::class . ':export')
            ->setArgument('permission', 'teams.canUpdateOwn');

        //- Surveys management (hence based on the team resource to fetch the ownership)
        /* @uses SurveysApiController::getAll() */
        $group->get('/teams/{team_id:[0-9]+}/surveys', SurveysApiController::class . ':getAll')
            ->setArgument('permission', 'teams.surveys.canViewOwn');
        /* @uses SurveysApiController::create() */
        $group->post('/teams/{team_id:[0-9]+}/surveys', SurveysApiController::class . ':create')
            ->setArgument('permission', 'teams.surveys.canCreateOwn');
        /* @uses SurveysApiController::update() */
        $group->patch('/teams/{team_id:[0-9]+}/surveys/{survey_uuid}', SurveysApiController::class . ':update')
            ->setArgument('permission', 'teams.surveys.canUpdateOwn');
        /* @uses SurveysApiController::delete() */
        $group->delete('/teams/{team_id:[0-9]+}/surveys/{survey_uuid}', SurveysApiController::class . ':delete')
            ->setArgument('permission', 'teams.surveys.canDeleteOwn');
    }

}