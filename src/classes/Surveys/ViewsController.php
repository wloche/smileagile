<?php
/**
 * Class ViewsController
 *
 * @package Surveys
 */

namespace Surveys;

use Core\Controller\Views;

use Core\Env;
use Core\Exception\NotFound;

use Core\Exception\Runtime;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class ViewsController
 *
 * @package Surveys
 */
class ViewsController extends Views
{

    /**
     * Generate the form to create a Survey
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws NotFound
     * @throws \Core\Exception\Range
     */
    public function form(Request $request, Response $response, array $args): Response
    {
        $team_id = (int) $args['team_id'];

        $this->getModule('logger')->addInfo("POST team #$team_id a new survey");

        try {
            $mapper = new \Teams\Mapper($this->getModule('db'));
            $team = $mapper->getById($team_id);
        } catch (NotFound $e) {
            $this->getModule('logger')->addError("POST team #$team_id a new survey, team does not exist");
            throw new NotFound( "Team does not exist");
        }

        $mapper = new Mapper($this->getModule('db'));
        $surveys = $mapper->getClosedByTeamWithNbVotes($team_id);

        $lastSurveys = $mapper->getByTeamId($team_id, null, 1);
        $lastSurvey = (count($lastSurveys) > 0)
                    ? $lastSurveys[0]
                    : null;

        try {
            $surveyPattern = new SurveyPattern($team, $lastSurvey);
            $surveyName = $surveyPattern->getProcessed();
        } catch (Runtime $e) {
            $this->getModule('logger')->addError($e->getMessage());
            $surveyName = '';
        }

        $this->getModule('view')->render($response, 'survey.html', [
            'page_title'   => $team->getName(),
            'team'         => $team,
            'surveys'      => $surveys,
            'survey_name'  => $surveyName
        ]);

        return $response;
    }

}