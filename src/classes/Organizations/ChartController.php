<?php
/**
 * Class Controller
 *
 * @package Organizations
 */
namespace Organizations;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use \Core\Settings;

use Core\Exception\Runtime;
use Core\Exception\NotFound;

/**
 * Class Controller
 *
 * @package Organizations
 */
class ChartController extends \Core\Controller\Views
{

    /**
     * Draw the chart
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     * 
     * @throws \Core\Exception\NotFound
     *
     * @todo Implement limit parameter
     */
    public function draw(Request $request, Response $response, array $args)
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Organizations\Entity expected, got ' . get_class($resource));
        }

        $org_id = (int) $args['id'];
        if ($resource->getId() !== $org_id) {
            throw new NotFound('Organization does not exist');
        }

        $mapper = new Mapper($this->getModule('db'));
        $teams = $mapper->getTeams($resource);

        $surveys = new \Surveys\Entities(\Surveys\Entities::DEFAULT, $this->getModule('db'));
        $voteMapper = new \Votes\Mapper($this->getModule('db'));
        $votes = new \Votes\Votes(Settings::getInstance()->sprints->num);

        /* @var $team \Teams\Entity */
        foreach ($teams as $team) {
            /* @var $survey \Surveys\Entity */
            foreach ($surveys->getByTeamId($team->getTeamId(), true, 10) as $rank => $survey) {
                /* @var $vote \Votes\Entity */
                foreach ($voteMapper->getBySurveyId($survey->getSurveyId()) as $vote) {
                    $votes->add($rank, $vote->getHappiness());
                }
            }
        }

        $grid = new \Charts\Grid(Settings::getInstance(), $votes);

        $grid->drawVotes();
        $grid->drawDeviation();
        $grid->drawAverage();
        $grid->drawLabels($surveys->getNames());

        $response->getBody()->write($grid->getImage());

        $filename = \Core\Request::getQueryParam($request, 'filename')
            ?: Settings::getInstance()->chart->filename;

        return $response
            ->withHeader('Content-Type', 'image/png')
            ->withHeader('Content-Disposition' ,'inline; filename=" ' . $filename . '"');

//        //--- Team exists
//        $surveys = new \Surveys\Entities(\Surveys\Entities::DEFAULT, $this->getModule('db'));
//
//        $voteMapper = new \Votes\Mapper($this->getModule('db'));
//        $votes = new \Votes\Votes(Settings::getInstance()->sprints->num);
//
//        /* @var $survey \Surveys\Entity */
//        foreach ($surveys->getByTeamId($team->getTeamId(), true, 10) as $rank => $survey) {
//            /* @var $vote \Votes\Entity */
//            foreach ($voteMapper->getBySurveyId($survey->getSurveyId()) as $vote) {
//                $votes->add($rank, $vote->getHappiness());
//            }
//        }
//
//        $grid = new Grid(Settings::getInstance(), $votes);
//
//        $grid->drawVotes();
//        $grid->drawDeviation();
//        $grid->drawAverage();
//        $grid->drawLabels($surveys->getNames());
//
//        $response->getBody()->write($grid->getImage());
//
//        $filename = \Core\Request::getQueryParam($request, 'filename')
//            ?: Settings::getInstance()->chart->filename;
//
//        return $response
//            ->withHeader('Content-Type', 'image/png')
//            ->withHeader('Content-Disposition' ,'inline; filename=" ' . $filename . '"');
    }

}