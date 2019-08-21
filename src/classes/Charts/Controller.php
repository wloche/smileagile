<?php
namespace Charts;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Settings;

class Controller
{

    public static function draw(Request $request, Response $response, array $args) {
        global $container;
        $team_id = (int) $args['team_id'];

        $container['logger']($container)->addInfo("GET chart for team #$team_id");
        //$this->logger->addInfo('GET surveys');

        $surveyMapper = new \Surveys\Mapper($container['db']($container));
        $surveys = $surveyMapper->getByTeamId($team_id);

        $voteMapper = new \Votes\Mapper($container['db']($container));
        $votes = new \Votes(Settings::getInstance()->sprints->num);


        $surveysTemp = [];

        /* @var $survey \Surveys\Entity */
        foreach ($surveys as $rank => $survey) {

            $surveysTemp[] = $survey->toArray();

            /* @var $vote \Votes\Entity */
            foreach ($voteMapper->getBySurveyId($survey->getSurveyId()) as $vote) {
                //$votesPerSprint[$survey->getSurveyId()][] = $vote->getHappiness();
                $votes->add($rank+1, $vote->getHappiness());
            }

            //$res[] = $survey->toArray();
            //$votes[] = $voteMapper->getBySurveyId($survey->getSurveyId());
        }
        //$response->withHeader('Content-Type', 'application/json; charset=utf-8');
        //$response->getBody()->write(json_encode($votesPerSprint));

        header('surveys: ' . json_encode($surveysTemp));

        $grid = new Grid(Settings::getInstance(), $votes);

        // 'Sprint 2019 WK03 Kraftwerk'
        // /(20[1-2][0-9]) (WK ?[0-9]?)\w+/ig
        // ''
    //    $grid->setAxisLabels();

        $grid->drawVotes();
        $grid->drawDeviation();
        $grid->drawAverage();

        //header('Content-Type: image/png');
        //unset($grid);

        //return $response->withHeader('Content-Type', 'image/png');

        //$response->withHeader('Content-Type', 'image/png');
        $response->getBody()->write($grid->getImage());

    //    $response = $this->view->render($response, "tickets.phtml", ["tickets" => $tickets, "router" => $this->router]);
        return $response->withHeader('Content-Type', 'image/png');
    }

}