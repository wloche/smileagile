<?php
/**
 * Class Controller
 *
 * @package Teams
 */

declare(strict_types=1);

namespace Teams;

use Core\Request as CoreRequest;
use Core\Exception\Runtime;
use Core\Exception\NotFound;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class Controller
 *
 * @package Teams
 */
class ViewsController extends \Core\Controller\Views
{

    /**
     * Get all Teams
     *
     * @param Request $request
     * @param Response $response
     *
     * @return Response
     *
     * @throws Runtime
     * @throws \Core\Exception\Range
     */
    public function getAll(Request $request, Response $response): Response
    {
        $userId = (int) $request->getAttribute('loggedUserId');
        $db = $this->getModule('db');

        //--- The user's own teams; an administrator's list also has the others' (TEAMS.ADMIN): their own tab
        $mine = [];
        $administered = [];
        $resource = $request->getAttribute('resource');
        if ($resource instanceof Entities) {
            /** @var Entity $team */
            foreach ($resource as $team) {
                $ownership = $team->getOwner($userId);
                $team->setAttribute('ownership', $ownership);
                if ($ownership !== null) {
                    $mine[] = $team;
                } else {
                    $administered[] = $team;
                }
            }
        }

        //--- The teammates' teams (the same email domain, their owners allow it)
        $user = (new \Users\Mapper($db))->getById($userId);
        $shared = iterator_to_array((new Mapper($db))->getByDomainName($user), false);

        //--- The owners' names: the teammates' teams and the administered ones (one query: the administrator's list
        //--- doesn't load the others' ownerships)
        $readOnly = array_merge($shared, $administered);
        $owners = [];
        if ($readOnly) {
            $ids = array_map(fn (Entity $team) => $team->getId(), $readOnly);
            $stmt = $db->prepare("SELECT o.team_id, o.user_id FROM ownership o
                WHERE o.resource = 'teams' AND o.team_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")");
            $stmt->execute($ids);
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $owners[(int) $row['team_id']][] = (int) $row['user_id'];
            }
        }
        $users = [];
        foreach ((new \Users\Mapper($db))->getByIds(array_values(array_unique(array_merge([], ...array_values($owners))))) as $owner) {
            //--- Without a middle name: no double space
            $users[$owner->getId()] = trim((string) preg_replace('/\s+/', ' ', $owner->getName()));
        }
        foreach ($readOnly as $team) {
            $team->setAttribute('owner_names', array_values(array_filter(array_map(
                fn (int $id) => $users[$id] ?? null,
                $owners[$team->getId()] ?? []
            ))));
        }

        //--- The user's organizations: their latest period's morale (Organizations\Morale)
        $departments = iterator_to_array((new \Organizations\Mapper($db))->getByUserId($userId), false);

        //--- The cards' data: two queries for all the teams
        $cards = (new Dashboard($db))->getCards(array_map(
            fn (Entity $team) => $team->getId(),
            array_merge($mine, $administered, $shared)
        ));

        //--- Start a survey (its modal): the next survey's name, from the team's pattern and its last survey
        foreach ($mine as $team) {
            $team->setAttribute('next_survey_name', self::nextSurveyName($team, $cards[$team->getId()]['last'] ?? null));
        }

        $this->getModule('view')->render($response, 'teams.html', [
            'page_title'   => _('My teams'),
            'teams'        => self::sortByAction($mine, $cards),
            'administered' => self::sortByAction($administered, $cards),
            'shared_teams' => $shared,
            'cards'        => $cards,
            'departments'  => $departments,
            'departments_morale' => (new \Organizations\Morale($db))->get($departments, 1, $userId),
            'user_id'      => $userId,
            'updated_team' => CoreRequest::getQueryParam($request, 'updated_team', CoreRequest::TYPE_INT),
            'survey_op'    => CoreRequest::getQueryParam($request, 'survey_op', CoreRequest::TYPE_STRING),
            'base_url'     => CoreRequest::baseUrl($request),
            //--- New team, Start a survey: disabled when a limit is reached (Users\Limits)
            'limits'       => (new \Users\Limits($db))->getReached($user),
        ]);

        return $response;
    }

    /**
     * The next survey's name, from the team's pattern (Surveys\SurveyPattern) and its last survey: none without a
     * pattern, or with an unknown token
     *
     * @param Entity $team
     * @param array|null $last Its last survey, its name ({@see Dashboard::getCards()})
     *
     * @return string
     */
    public static function nextSurveyName(Entity $team, ?array $last): string
    {
        if (trim($team->getSurveyPattern()) === '') {
            return '';
        }
        try {
            return trim((new \Surveys\SurveyPattern($team, $last ? new \Surveys\Entity(['team_id' => $team->getId(), 'name' => $last['name']]) : null))->getProcessed());
        } catch (Runtime $e) {
            return '';
        }
    }

    /**
     * The favorites always first; then, in each group, the teams needing an action: a survey open, then a morale below
     * its usual range; then the latest activity, the name
     *
     * @param Entity[] $teams
     * @param array $cards {@see Dashboard::getCards()}
     * @return Entity[]
     */
    public static function sortByAction(array $teams, array $cards): array
    {
        $favorite = function (Entity $team): int {
            $ownership = $team->getAttribute('ownership');
            return $ownership !== null && $ownership->getIsFavorite() ? 0 : 1;
        };
        $rank = function (Entity $team) use ($cards): int {
            $card = $cards[$team->getId()] ?? null;
            return match (true) {
                $card !== null && in_array($card['state'], ['open', 'anomaly'], true) => 0,
                $card !== null && $card['status'] < 0                                => 1,
                default                                                               => 2,
            };
        };
        usort($teams, fn (Entity $a, Entity $b) => [
            $favorite($a), $rank($a), $cards[$b->getId()]['activity'] ?? '', mb_strtolower($a->getName())
        ] <=> [
            $favorite($b), $rank($b), $cards[$a->getId()]['activity'] ?? '', mb_strtolower($b->getName())
        ]);

        return $teams;
    }

    /**
     * Generate the form to edit a team
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws NotFound
     * @throws Runtime
     * @throws \Core\Exception\Range
     */
    public function form(Request $request, Response $response, array $args): Response
    {
        return $this->renderForm($request, $response, $args, false);
    }

    /**
     * Generate the form to create a team
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws NotFound
     * @throws Runtime
     * @throws \Core\Exception\Range
     */
    public function formNew(Request $request, Response $response, array $args): Response
    {
        return $this->renderForm($request, $response, $args, true);
    }

    /**
     * The form, to create a team or to edit it
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @param bool $new
     *
     * @return Response
     *
     * @throws NotFound
     * @throws Runtime
     * @throws \Core\Exception\Range
     */
    private function renderForm(Request $request, Response $response, array $args, bool $new): Response
    {
        if ($new) {
            $title = _('Create a team');
            $resource = (new Entity([], true))
            ->setSurveyPattern('%%TEAM%% Sprint %%LAST+1%%')
            ->setChartFilename('%%TEAM%% Happiness.png');

            $userIds = [(int) $request->getAttribute('loggedUserId')];
        } else {
            $resource = $request->getAttribute('resource');
            if (!$resource instanceof Entity) {
                throw new Runtime('\Teams\Entity expected, got ' . get_debug_type($resource));
            }
            $title = $resource->getName();

            $team_id = (int) $args['team_id'];
            if ($resource->getId() !== $team_id) {
                throw new NotFound('Team does not exist');
            }

            $userIds = $resource->getOwners()->getUserIds($resource);
        }

        //--- Its picture's size: larger than the Open Graph's, the chats may crop it
        $pictureMayBeCropped = false;
        if ($resource->getPictureName()) {
            try {
                $picture = \Core\Image::factory($resource);
                $pictureMayBeCropped = Picture::mayBeCropped((int) $picture->getWidth(), (int) $picture->getHeight());
            } catch (\Core\Exception $e) {
                //--- Gone (f.e. a local picture lost at a deploy): nothing to warn about
            }
        }

        $usersMapper = new \Users\Mapper($this->getModule('db'));
        $this->getModule('view')->render($response, 'team.html', [
            'page_title'             => $title,
            'team'                   => $resource,
            'picture_may_be_cropped' => $pictureMayBeCropped,
            'users'                  => $usersMapper->getByIds($userIds)
        ]);

        return $response;
    }

    /**
     * Export/import one team and dependencies
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws NotFound
     * @throws Runtime
     * @throws \Core\Exception\Range
     */
    public function exportImport(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Teams\Entity expected, got ' . get_debug_type($resource));
        }
        $title = $resource->getName();

        $team_id = (int) $args['team_id'];
        if ($resource->getId() !== $team_id) {
            throw new NotFound('Team does not exist');
        }

        $this->getModule('view')->render($response, 'team.export-import.html', [
            'page_title' => $title,
            'team'       => $resource
        ]);

        return $response;
    }

}