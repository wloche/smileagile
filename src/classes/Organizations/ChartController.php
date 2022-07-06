<?php
/**
 * Class Controller
 *
 * @package Organizations
 */
namespace Organizations;

use Charts\Formatters\GdGrid;
use Charts\Formatters\SvgGrid;
use Charts\Grid;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use \Core\Settings;

use Core\Exception\Runtime;
use Core\Exception\NotFound;
use Core\Exception\Range;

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
     * @throws NotFound
     * @throws Runtime
     * @throws Range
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

        $dayShift = \Core\Request::getQueryParam($request, 'day_shift', \Core\Request::TYPE_INT, 0);

        $surveysMapper = new \Surveys\Mapper($this->getModule('db'));

        $voteMapper = new \Votes\Mapper($this->getModule('db'));
        $votes = new \Votes\Votes(Settings::getInstance()->sprints->num);

        $ranks = [];
        $rank = 0;
        foreach ($surveysMapper->getByOrganizationId($resource, true, 10, $dayShift) as $yearWeek => $surveys) {

            if (!array_key_exists($yearWeek, $ranks)) {
                $ranks[$yearWeek] = ++$rank;
            }

            /* @var $survey \Surveys\Entity */
            foreach ($surveys as $survey) {
                /* @var $vote \Votes\Entity */
                foreach ($voteMapper->getBySurveyId($survey->getSurveyId()) as $vote) {
                    $votes->add($rank, $vote->getHappiness());
                }
            }
        }


        $formatterGrid = new SvgGrid();
//        $formatterGrid = new GdGrid();
        $grid = new Grid(Settings::getInstance(), $votes, $formatterGrid);

        $grid->drawVotes();
        $grid->drawDeviation();
        $grid->drawAverage();
        $grid->drawLabels(array_flip($ranks));

        $response->getBody()->write($grid->getImage());

        $filename = \Core\Request::getQueryParam($request, 'filename')
            ?: Settings::getInstance()->chart->filename;

        return $response
            ->withHeader('Content-Type', $grid->getContentType())
            ->withHeader('Content-Disposition' ,'inline; filename=" ' . $filename . '"');
    }

}