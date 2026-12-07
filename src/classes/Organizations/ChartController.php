<?php
/**
 * Class Controller
 *
 * @package Organizations
 */
declare(strict_types=1);

namespace Organizations;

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
     */
    public function draw(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Organizations\Entity expected, got ' . get_debug_type($resource));
        }

        $org_id = (int) $args['id'];
        if ($resource->getId() !== $org_id) {
            throw new NotFound('Organization does not exist');
        }

        //--- Its periods (Organizations\Periods: its own day shift and weeks), the morale page's: the latest ones, the
        //--- small numbers hidden (no bar)
        $periods = ViewsController::getPeriodsShown($request);
        $morale = (new Morale($this->getModule('db')))
            ->get([$resource], $periods, (int) $request->getAttribute('loggedUserId'))[$resource->getId()];

        $votes = new \Votes\Votes(max(1, count($morale['periods'])));
        $labels = [];
        $ranges = [];
        foreach ($morale['periods'] as $i => $period) {
            $labels[$i + 1] = $period['label'];
            $ranges[$i + 1] = $period['range'];
            foreach ($period['counts'] ?? [] as $score => $n) {
                if ($n) {
                    $votes->add($i + 1, $score, $n);
                }
            }
        }

        $formatterGrid = new SvgGrid();
        $grid = new Grid(Settings::getInstance(), $votes, $formatterGrid);

        $grid->draw($labels, \Charts\Controller::getScale($request), $ranges);

        $response->getBody()->write($grid->getImage());

        $filename = \Core\Request::getQueryParam($request, 'filename')
            ?: Settings::getInstance()->chart->filename;

        return $response
            ->withHeader('Content-Type', $grid->getContentType())
            ->withHeader('Content-Disposition' ,'inline; filename="' . $filename . '"');
    }

}