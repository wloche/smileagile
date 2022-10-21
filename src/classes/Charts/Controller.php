<?php
/**
 * Class Controller
 *
 * @package Charts
 */
namespace Charts;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use \Core\Settings;

/**
 * Class Controller
 *
 * @package Charts
 */
class Controller extends \Core\Controller
{

    /**
     * @throws \Core\Exception\Runtime
     * @throws \Core\Exception
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\NotFound
     */
    public function drawByToken(Request $request, Response $response, array $args): Response
    {
        return $this->draw($request, $response, $args);
    }

    /**
     * @throws \Core\Exception\Runtime
     * @throws \Core\Exception
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\NotFound
     */
    public function draw(Request $request, Response $response, array $args): Response
    {
        $team_id = (int) $args['team_id'];

        //--- Check the team exists
        $mapper = new \Teams\Mapper($this->getModule('db'));
        $team = $mapper->getById($team_id);

        //--- Team exists
        $surveys = new \Surveys\Entities(\Surveys\Entities::DEFAULT, $this->getModule('db'));

        $nbSprints = \Core\Request::getQueryParam($request, 'nb_sprints')
            ?: Settings::getInstance()->sprints->num;

        $voteMapper = new \Votes\Mapper($this->getModule('db'));
        $votes = new \Votes\Votes($nbSprints);

        /* @var $survey \Surveys\Entity */
        foreach ($surveys->getByTeamId($team->getTeamId(), true, $nbSprints) as $rank => $survey) {
            /* @var $vote \Votes\Entity */
            foreach ($voteMapper->getBySurveyId($survey->getSurveyId()) as $vote) {
                $votes->add($rank, $vote->getHappiness());
            }
        }

        $formatterGrid = FormatterGrid::strategy($team);
        $grid = new Grid(Settings::getInstance(), $votes, $formatterGrid);

        $grid->drawVotes();
        $grid->drawDeviation();
        $grid->drawAverage();
        $grid->drawLabels($surveys->getNames());

        $response->getBody()->write($grid->getImage());

        $filename = \Core\Request::getQueryParam($request, 'filename')
            ?: Settings::getInstance()->chart->filename;

        return $response
            ->withHeader('Content-Type', $grid->getContentType())
            ->withHeader('Content-Disposition' ,'inline; filename=" ' . $filename . '"');
    }

}