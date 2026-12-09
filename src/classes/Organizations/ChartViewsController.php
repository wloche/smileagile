<?php
/**
 * Class ChartViewsController
 *
 * @package Organizations
 */
declare(strict_types=1);

namespace Organizations;

use Charts\Grid;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use \Core\Settings;

use Core\Exception\Runtime;
use Core\Exception\NotFound;
use Core\Exception\Range;

/**
 * Class ChartViewsController
 *
 * A department's chart: the viewer's (the morale page's, its download), or a public link's, with no viewer
 *
 * @package Organizations
 */
class ChartViewsController extends \Core\Controller\Views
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

        return $this->drawFor($request, $response, $resource, (int) $request->getAttribute('loggedUserId'));
    }

    /**
     * Draw the chart via its public link: with no viewer, even signed in (the small numbers hidden: Morale's base rule,
     * its publisher's chart too, an owner of every team); a team's own votes known, the others' may be worked out by
     * subtracting them (the sharing panel says so)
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
     * @throws \Core\Exception\Forbidden
     * @throws \Core\Exception\Unauthorized
     */
    public function drawByToken(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity || $resource->getId() !== (int) $args['id']) {
            throw new NotFound('Organization does not exist');
        }

        $db = $this->getModule('db');
        $link = \Tokens\Link::verify($request, $resource, (string) $args['token'], $db);

        //--- Its publisher must still own every team of the department: a team attached since, or theirs no more (their
        //--- account deleted: none)
        if ((new \OrganizationsTeams\Mapper($db))->getTeamsNotOwnedBy($resource->getId(), (int) $link->getUserId())) {
            throw new \Core\Exception\Forbidden("The link's publisher does not own every team of the department");
        }

        //--- Checked again on each view (no cache): a revoked link stops at once
        return $this->drawFor($request, $response, $resource, 0)
            ->withHeader('Cache-Control', \Auth\CacheControl::NO_CACHE);
    }

    /**
     * Draw the chart as a viewer sees it
     *
     * @param Request $request
     * @param Response $response
     * @param Entity $resource
     * @param int $userId The viewer: the teams they read hide nothing (Morale::get()); 0, none
     * @return Response
     *
     * @throws NotFound
     * @throws Runtime
     * @throws Range
     */
    private function drawFor(Request $request, Response $response, Entity $resource, int $userId): Response
    {
        //--- Its periods (Organizations\Periods: its own day shift and weeks), the morale page's: the latest ones, the
        //--- small numbers hidden (no bar)
        $periods = ViewsController::getPeriodsShown($request);
        $morale = (new Morale($this->getModule('db')))
            ->get([$resource], $periods, $userId)[$resource->getId()];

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

        //--- PNG or SVG: its file name's extension, as a team's
        $grid = new Grid(Settings::getInstance(), $votes, \Charts\FormatterGrid::strategy($resource->getChartFilename()));

        $grid->draw($labels, \Charts\ViewsController::getScale($request), $ranges);

        $response->getBody()->write($grid->getImage());

        return $response
            ->withHeader('Content-Type', $grid->getContentType())
            ->withHeader('Content-Disposition', \Charts\ViewsController::contentDisposition(\Core\Request::getQueryParam($request, 'filename'), $grid->getContentType()));
    }

}