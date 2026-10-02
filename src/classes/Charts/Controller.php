<?php
/**
 * Class Controller
 *
 * @package Charts
 */
namespace Charts;

use Core\Exception;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Core\Settings;

/**
 * Class Controller
 *
 * @package Charts
 */
class Controller extends \Core\Controller
{

    /**
     * Draw the chart via a given token
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     *
     * @throws Exception\Forbidden
     * @throws Exception\Runtime
     * @throws Exception\NotFound
     * @throws Exception\Range
     * @throws Exception
     */
    public function drawByToken(Request $request, Response $response, array $args): Response
    {
        /** @var $resource \Teams\Entity */
        $resource = $request->getAttribute('resource');

        if (!$resource instanceof \Teams\Entity) {
            throw new Exception\Runtime('\Teams\Entities expected, got ' . get_class($resource));
        }

        $jwt = $args['token'];

        try {
            $token = \Auth\Jwt::parse($jwt);
        } catch (\Exception $e) {
            throw new Exception\Forbidden('Token is invalid');
        }

        if (!$token->hasBeenIssuedBy($request->getUri()->getHost())) {
            throw new Exception\Forbidden('Token has been issued for another service');
        }
        if ($token->isExpired(new \DateTime())) {
            throw new Exception\Unauthorized('Token has expired');
        }

        if (
            $token->claims()->get('resource') !== $resource->getResourceId()
            || $token->claims()->get('resource-id') !== $resource->getId()
        ) {
            throw new Exception\Forbidden('Resource not allowed via this token');
        }

        //--- Revoked or replaced (#916): only the team's stored token opens its chart
        try {
            $stored = (new \Tokens\Mapper($this->getModule('db')))->getByTeam($resource->getId());
        } catch (Exception\NotFound $e) {
            throw new Exception\Forbidden('Token has been revoked');
        }
        if (!hash_equals((string) $stored->getJwt(), $jwt)) {
            throw new Exception\Forbidden('Token has been revoked');
        }

        return $this->draw($request, $response, $args);
    }

    /**
     * Draw the chart via a given team (and permission allows)
     *
     * @throws Exception\Runtime
     * @throws Exception\Range
     * @throws Exception\NotFound
     * @throws Exception
     */
    public function draw(Request $request, Response $response, array $args): Response
    {
        $team_id = (int) $args['team_id'];

        //--- Check the team exists
        $mapper = new \Teams\Mapper($this->getModule('db'));
        $team = $mapper->getById($team_id);

        //--- Team exists
        $nbSprints = \Core\Request::getQueryParam($request, 'nb_sprints')
            ?: Settings::getInstance()->sprints->num;

        $grid = self::drawGrid($this->getModule('db'), $team, (int) $nbSprints, FormatterGrid::strategy($team));

        $response->getBody()->write($grid->getImage());

        $filename = \Core\Request::getQueryParam($request, 'filename')
            ?: Settings::getInstance()->chart->filename;

        return $response
            ->withHeader('Content-Type', $grid->getContentType())
            ->withHeader('Content-Disposition' ,'inline; filename=" ' . $filename . '"');
    }

    /**
     * Draw the chart of a team: its last closed surveys. Also used by the MCP server (#924).
     *
     * @param \PDO $db
     * @param \Teams\Entity $team
     * @param int $nbSprints
     * @param FormatterGrid $formatterGrid PNG or SVG, f.e. {@see FormatterGrid::strategy()} for the team's format
     *
     * @return Grid
     *
     * @throws Exception\Runtime
     * @throws Exception\Range
     */
    public static function drawGrid(\PDO $db, \Teams\Entity $team, int $nbSprints, FormatterGrid $formatterGrid): Grid
    {
        $surveys = new \Surveys\Entities(\Surveys\Entities::DEFAULT, $db);

        $voteMapper = new \Votes\Mapper($db);
        $votes = new \Votes\Votes($nbSprints);

        /* @var $survey \Surveys\Entity */
        foreach ($surveys->getByTeamId($team->getTeamId(), true, $nbSprints) as $rank => $survey) {
            /* @var $vote \Votes\Entity */
            foreach ($voteMapper->getBySurveyId($survey->getSurveyId()) as $vote) {
                $votes->add($rank, $vote->getHappiness());
            }
        }

        $grid = new Grid(Settings::getInstance(), $votes, $formatterGrid);

        $grid->drawVotes();
        $grid->drawDeviation();
        $grid->drawAverage();
        $grid->drawLabels($surveys->getNames());

        return $grid;
    }

}