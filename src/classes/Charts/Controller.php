<?php
/**
 * Class Controller
 *
 * @package Charts
 */

declare(strict_types=1);

namespace Charts;

use Core\Exception;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Core\Settings;

/**
 * Class Controller
 *
 * A team's morale page and its chart's image (under /views)
 *
 * @package Charts
 */
class Controller extends \Core\Controller\Views
{
    /** The most sprints drawn: the chart's (a public link's too) and the morale page's */
    public const int MAX_SPRINTS = 50;

    /** The longest file name of a chart, its extension included */
    public const int MAX_FILENAME = 100;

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
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof \Teams\Entity) {
            throw new Exception\Runtime('\Teams\Entity expected, got ' . get_debug_type($resource));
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

        //--- Revoked or replaced: only the team's stored token opens its chart
        try {
            $stored = (new \Tokens\Mapper($this->getModule('db')))->getByTeam($resource->getId());
        } catch (Exception\NotFound $e) {
            throw new Exception\Forbidden('Token has been revoked');
        }
        if (!hash_equals((string) $stored->getJwt(), $jwt)) {
            throw new Exception\Forbidden('Token has been revoked');
        }

        //--- Checked again on each view, not the guest pages' day in a cache (Auth\AclMiddleware): a revoked link stops
        //--- at once, a wiki shows the latest sprint
        return $this->draw($request, $response, $args)->withHeader('Cache-Control', \Auth\CacheControl::NO_CACHE);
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
        $grid = self::drawGrid(
            $this->getModule('db'), $team, self::getNbSprints($request), FormatterGrid::strategy($team), self::getScale($request)
        );

        $response->getBody()->write($grid->getImage());

        return $response
            ->withHeader('Content-Type', $grid->getContentType())
            ->withHeader('Content-Disposition', self::contentDisposition(\Core\Request::getQueryParam($request, 'filename'), $grid->getContentType()));
    }

    /**
     * The team's morale page: its last closed surveys as stacked bars (teams.morale.js), a sprint's votes and comments
     * on a click; the image chart to download
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     *
     * @throws Exception\NotFound
     * @throws Exception\Runtime
     */
    public function morale(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof \Teams\Entity || $resource->getId() !== (int) $args['team_id']) {
            throw new Exception\NotFound('Team does not exist');
        }

        $nbSprints = self::getNbSprints($request);

        $this->getModule('view')->render($response, 'teams.morale.html', [
            'page_title' => $resource->getName(),
            'team'       => $resource,
            'nb_sprints' => $nbSprints,
            'sprints'    => self::getSprints($this->getModule('db'), $resource, $nbSprints),
        ]);

        return $response;
    }

    /**
     * The last closed surveys of a team, the oldest first: their votes per score, average and comments
     *
     * @param \PDO $db
     * @param \Teams\Entity $team
     * @param int $nbSprints
     * @return array[] name, label (the name without the team's), counts (score => number of votes), total, average
     *                 (null without votes), comments ([score, text], the voters' words: to show as text), uncommented
     *                 (score => number of votes without a comment)
     *
     * @throws Exception\Runtime
     */
    public static function getSprints(\PDO $db, \Teams\Entity $team, int $nbSprints): array
    {
        $surveys = (new \Surveys\Entities(\Surveys\Entities::DEFAULT, $db))->getByTeamId($team->getTeamId(), true, $nbSprints);
        $labels = $surveys->getNames();
        $voteMapper = new \Votes\Mapper($db);

        $sprints = [];
        /* @var $survey \Surveys\Entity */
        foreach ($surveys as $rank => $survey) {
            $counts = array_fill(0, Grid::VOTE_MAX + 1, 0);
            $uncommented = $counts;
            $comments = [];
            /* @var $vote \Votes\Entity */
            foreach ($voteMapper->getBySurveyId($survey->getSurveyId()) as $vote) {
                $counts[(int) $vote->getHappiness()]++;
                if (trim((string) $vote->getComment()) !== '') {
                    $comments[] = [(int) $vote->getHappiness(), (string) $vote->getComment()];
                } else {
                    $uncommented[(int) $vote->getHappiness()]++;
                }
            }
            //--- The happiest first, then by text: not in the votes' order (anonymity)
            usort($comments, fn ($a, $b) => [$b[0], $a[1]] <=> [$a[0], $b[1]]);

            $total = array_sum($counts);
            $sum = 0;
            foreach ($counts as $score => $n) {
                $sum += $score * $n;
            }
            $sprints[] = [
                'name'     => $survey->getName(),
                'label'    => ($labels[$rank] ?? '') !== '' ? $labels[$rank] : $survey->getName(),
                'counts'   => $counts,
                'total'    => $total,
                'average'  => $total ? round($sum / $total, 2) : null,
                'comments'    => $comments,
                'uncommented' => $uncommented,
            ];
        }

        return $sprints;
    }

    /**
     * The number of sprints asked for (?nb_sprints=), from 1 to {@see MAX_SPRINTS}: the settings' by default
     *
     * @param Request $request
     * @return int
     */
    public static function getNbSprints(Request $request): int
    {
        $nbSprints = (int) (\Core\Request::getQueryParam($request, 'nb_sprints') ?: Settings::getInstance()->sprints->num);

        return max(1, min(self::MAX_SPRINTS, $nbSprints));
    }

    /**
     * A chart's Content-Disposition, its file name f.e. from the query cleaned (a header never carries a request's raw
     * text): letters, digits, "-", "_" and "." only, the spaces as "-", the image's extension; a name with accents kept
     * readable with filename* (RFC 6266), its ASCII name as the fallback
     *
     * @param string|null $filename The name asked for; empty once cleaned: the default one (Settings chart.filename)
     * @param string $contentType The image's: its extension
     * @return string
     */
    public static function contentDisposition(?string $filename, string $contentType): string
    {
        $extension = $contentType === 'image/svg+xml' ? 'svg' : 'png';

        $name = self::cleanFilename((string) $filename);
        if ($name === '') {
            $name = self::cleanFilename((string) Settings::getInstance()->chart->filename);
        }
        if ($name === '') {
            $name = 'chart';
        }
        //--- The fallback: the accented letters as "_"
        $ascii = trim((string) preg_replace('/[^\x00-\x7F]/u', '_', $name), '_');
        if ($ascii === '') {
            $ascii = 'chart';
        }

        $header = "inline; filename=\"$ascii.$extension\"";
        if ($ascii !== $name) {
            $header .= "; filename*=UTF-8''" . rawurlencode("$name.$extension");
        }

        return $header;
    }

    /**
     * A file name cleaned: letters, digits, "-", "_" and "." only, the spaces as "-", without its extension (.png, .svg),
     * short enough for one to be added ({@see MAX_FILENAME})
     *
     * @param string $name
     * @return string Empty: nothing left, or not UTF-8
     */
    private static function cleanFilename(string $name): string
    {
        if (!mb_check_encoding($name, 'UTF-8')) {
            return '';
        }
        $name = (string) preg_replace('/\.(png|svg)$/iu', '', trim($name));
        $name = (string) preg_replace(['/\s+/u', '/[^\p{L}\p{M}\p{N}._-]+/u', '/-{2,}/'], ['-', '', '-'], $name);

        return trim(mb_substr(trim($name, '-._'), 0, self::MAX_FILENAME - 4), '-._');
    }

    /**
     * The bars' scale asked for: ?scale=votes (their number), else their share (100%)
     *
     * @param Request $request
     * @return string {@see Grid::SCALE_PERCENT} or {@see Grid::SCALE_VOTES}
     */
    public static function getScale(Request $request): string
    {
        return \Core\Request::getQueryParam($request, 'scale') === Grid::SCALE_VOTES
            ? Grid::SCALE_VOTES
            : Grid::SCALE_PERCENT;
    }

    /**
     * Draw the chart of a team: its last closed surveys. Also used by the MCP server (its chart resource).
     *
     * @param \PDO $db
     * @param \Teams\Entity $team
     * @param int $nbSprints
     * @param FormatterGrid $formatterGrid PNG or SVG, f.e. {@see FormatterGrid::strategy()} for the team's format
     * @param string $scale The bars' scale: {@see Grid::SCALE_PERCENT} or {@see Grid::SCALE_VOTES}
     *
     * @return Grid
     *
     * @throws Exception\Runtime
     * @throws Exception\Range
     */
    public static function drawGrid(
        \PDO $db, \Teams\Entity $team, int $nbSprints, FormatterGrid $formatterGrid, string $scale = Grid::SCALE_PERCENT
    ): Grid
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

        $grid->draw($surveys->getNames(), $scale);

        return $grid;
    }

}