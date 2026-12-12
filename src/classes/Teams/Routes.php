<?php
/**
 * Implements the routes for Teams
 *
 * @package Teams
 */
declare(strict_types=1);
namespace Teams;

use Auth\Permission;
use Core\Routes\Abstracts;

use Teams\ViewsController as TeamsViewsController;
use Teams\ApiController as TeamsApiController;

use Surveys\ApiController as SurveysApiController;

use Votes\ViewsController as VotesViewsController;
use Charts\ViewsController as ChartsViewsController;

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
        Permission::set($group->get('/teams', TeamsViewsController::class . ':getAll'), 'teams.canReadOwn');
        /* @uses \Teams\ViewsController::formNew() */
        Permission::set($group->get('/teams/new', TeamsViewsController::class . ':formNew'), 'teams.canCreateOwn');
        /* @uses \Teams\ViewsController::form() */
        Permission::set(
            $group->get('/teams/{team_id:[0-9]+}', TeamsViewsController::class . ':form'),
            'teams.canUpdateOwn'
        );
        /* @uses \Teams\ViewsController::exportImport() */
        Permission::set(
            $group->get('/teams/{team_id:[0-9]+}/exportImport', TeamsViewsController::class . ':exportImport'),
            'teams.canUpdateOwn'
        );

        /* @uses VotesViewsController::comments() */
        Permission::set(
            $group->get('/teams/{team_id:[0-9]+}/comments', VotesViewsController::class . ':comments'),
            'teams.canReadOwn'
        );

        //- Chart
        /* @uses ChartsViewsController::morale() */
        Permission::set(
            $group->get('/teams/{team_id:[0-9]+}/morale', ChartsViewsController::class . ':morale'),
            'teams.canReadOwn'
        );
        /* @uses ChartsViewsController::drawByToken() */
        Permission::set(
            $group->get('/teams/{team_id:[0-9]+}/chart/token/{token}', ChartsViewsController::class . ':drawByToken'),
            \Auth\Acl::PRIVILEGE_GUEST
        );
        /* @uses ChartsViewsController::draw() */
        Permission::set(
            $group->get('/teams/{team_id:[0-9]+}/chart', ChartsViewsController::class . ':draw'),
            'teams.canReadOwn'
        );
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
        //- Teams
        /* @uses TeamsApiController::getAll() */
        Permission::set($group->get('/teams', TeamsApiController::class . ':getAll'), 'teams.canReadOwn');
        /* @uses TeamsApiController::getOne() */
        Permission::set(
            $group->get('/teams/{team_id:[0-9]+}', TeamsApiController::class . ':getOne'),
            'teams.canReadOwn'
        );
        /* @uses TeamsApiController::create() */
        Permission::set($group->post('/teams', TeamsApiController::class . ':create'), 'teams.canCreateOwn');
        /* @uses TeamsApiController::delete() */
        Permission::set(
            $group->delete('/teams/{team_id:[0-9]+}', TeamsApiController::class . ':delete'),
            'teams.canDeleteOwn'
        );
        /* @uses TeamsApiController::update() */
        Permission::set(
            $group->put('/teams/{team_id:[0-9]+}', TeamsApiController::class . ':update'),
            'teams.canUpdateOwn'
        );
        /* @uses TeamsApiController::uploadPicture() */
        Permission::set(
            $group->post('/teams/{team_id:[0-9]+}/picture', TeamsApiController::class . ':uploadPicture'),
            'teams.canUpdateOwn'
        );
        /* @uses TeamsApiController::deletePicture() */
        Permission::set(
            $group->delete('/teams/{team_id:[0-9]+}/picture', TeamsApiController::class . ':deletePicture'),
            'teams.canUpdateOwn'
        );
        /* @uses TeamsApiController::exportImport() */
        Permission::set(
            $group->get('/teams/{team_id:[0-9]+}/export', TeamsApiController::class . ':export'),
            'teams.canUpdateOwn'
        );

        //- Surveys management (hence based on the team resource to fetch the ownership)
        /* @uses SurveysApiController::getAll() */
        Permission::set(
            $group->get('/teams/{team_id:[0-9]+}/surveys', SurveysApiController::class . ':getAll'),
            'teams.surveys.canViewOwn'
        );
        /* @uses SurveysApiController::create() */
        Permission::set(
            $group->post('/teams/{team_id:[0-9]+}/surveys', SurveysApiController::class . ':create'),
            'teams.surveys.canCreateOwn'
        );
        /* @uses SurveysApiController::update() */
        Permission::set(
            $group->patch('/teams/{team_id:[0-9]+}/surveys/{survey_uuid}', SurveysApiController::class . ':update'),
            'teams.surveys.canUpdateOwn'
        );
        /* @uses SurveysApiController::delete() */
        Permission::set(
            $group->delete('/teams/{team_id:[0-9]+}/surveys/{survey_uuid}', SurveysApiController::class . ':delete'),
            'teams.surveys.canDeleteOwn'
        );
        //- An open survey's votes
        /* @uses \Votes\ApiController::deleteAll() */
        Permission::set(
            $group->delete('/teams/{team_id:[0-9]+}/surveys/{survey_uuid}/votes', \Votes\ApiController::class . ':deleteAll'),
            'teams.surveys.canDeleteOwn'
        );
    }

}