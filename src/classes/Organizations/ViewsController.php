<?php
/**
 * Class Controller
 *
 * @package Organizations
 */

declare(strict_types=1);

namespace Organizations;

use Core\Exception\NotFound;
use Core\Request as CoreRequest;
use Core\Exception\Runtime;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class Controller
 *
 * @package Organizations
 */
class ViewsController extends \Core\Controller\Views
{
    /** The periods of an organization's card: its sparkline */
    public const int CARD_PERIODS = 8;


    /**
     * Get all Organizations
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

        //--- The user's own organizations; an administrator's list also has the others' (ORGANIZATIONS.ADMIN)
        $mine = [];
        $administered = [];
        $resource = $request->getAttribute('resource');
        if ($resource instanceof Entities) {
            foreach ($resource as $organization) {
                if ($organization->getUserId() === $userId) {
                    $mine[] = $organization;
                } else {
                    $administered[] = $organization;
                }
            }
        }

        //--- The administered organizations' owners
        $owners = [];
        foreach ((new \Users\Mapper($db))->getByIds(array_values(array_unique(array_map(fn (Entity $o) => $o->getUserId(), $administered)))) as $user) {
            $owners[$user->getId()] = trim((string) preg_replace('/\s+/', ' ', $user->getName()));
        }
        foreach ($administered as $organization) {
            $organization->setAttribute('owner_name', $owners[$organization->getUserId()] ?? '');
        }

        $cards = self::getCards($db, array_merge($mine, $administered), $userId);
        $order = fn (array $organizations) => self::sortByAttention($organizations, $cards);

        $this->getModule('view')->render($response, 'organizations.html', [
            'page_title'           => _('My departments'),
            'organizations'        => $order($mine),
            'administered'         => $order($administered),
            'cards'                => $cards,
            'updated_organization' => CoreRequest::getQueryParam($request, 'updated_organization', CoreRequest::TYPE_INT),
        ]);

        return $response;
    }

    /**
     * An organization's morale page: its periods as stacked bars (morale.html, teams.morale.js), a period's votes and
     * teams on a click (counts only, no comment; the small teams hidden)
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     *
     * @throws NotFound
     */
    public function morale(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity || $resource->getId() !== (int) $args['id']) {
            throw new NotFound('Organization does not exist');
        }

        $periods = self::getPeriodsShown($request);
        $db = $this->getModule('db');
        $morale = (new Morale($db))->get([$resource], $periods, (int) $request->getAttribute('loggedUserId'))[$resource->getId()];

        //--- The teams the user may open: a link each
        $readable = Morale::readableTeams($db, (int) $request->getAttribute('loggedUserId'), array_column($morale['teams'], 'id'));
        foreach ($morale['periods'] as &$period) {
            foreach ($period['teams'] as &$team) {
                $team['readable'] = in_array($team['id'], $readable, true);
            }
            unset($team);
        }
        unset($period);
        foreach ($morale['teams'] as &$team) {
            $team['readable'] = in_array($team['id'], $readable, true);
        }
        unset($team);

        //--- Its public link: published by an owner of all its teams only (the others named); one published stays open
        //--- to its revocation
        $notOwned = (new \OrganizationsTeams\Mapper($db))
            ->getTeamsNotOwnedBy($resource->getId(), (int) $request->getAttribute('loggedUserId'));
        try {
            (new \Tokens\Mapper($db))->getByOrganization($resource->getId());
            $linkPublished = true;
        } catch (NotFound) {
            $linkPublished = false;
        }

        $this->getModule('view')->render($response, 'organizations.morale.html', [
            'page_title'   => $resource->getName(),
            'organization' => $resource,
            'periods'      => $morale['periods'],
            'teams'        => $morale['teams'],
            'weeks'        => $morale['weeks'],
            'nb_periods'   => $periods,
            'is_owner'     => $resource->getUserId() === (int) $request->getAttribute('loggedUserId'),
            'teams_not_owned' => $notOwned,
            'link_published'  => $linkPublished,
        ]);

        return $response;
    }

    /**
     * The periods shown: ?nb_periods (4 to 26), else {@see CARD_PERIODS}
     *
     * @param Request $request
     * @return int
     */
    public static function getPeriodsShown(Request $request): int
    {
        $periods = (int) CoreRequest::getQueryParam($request, 'nb_periods');

        return $periods ? max(4, min(26, $periods)) : self::CARD_PERIODS;
    }

    /**
     * The organizations' cards: their periods (the last {@see CARD_PERIODS}), their teams' own latest morale, the teams
     * the user may open
     *
     * @param \PDO $db
     * @param Entity[] $organizations
     * @param int $userId
     * @return array Organization ID => [periods, weeks, teams: [id, name, average (null: none or hidden), status,
     *               hidden, readable]] (Morale::get())
     */
    public static function getCards(\PDO $db, array $organizations, int $userId): array
    {
        $cards = (new Morale($db))->get($organizations, self::CARD_PERIODS, $userId);

        //--- The teams' own latest morale (the teams' cards), hidden under Morale::MIN_VOTES votes
        $teamIds = [];
        foreach ($cards as $card) {
            $teamIds = array_merge($teamIds, array_column($card['teams'], 'id'));
        }
        $teamCards = (new \Teams\Dashboard($db))->getCards($teamIds);
        $readable = Morale::readableTeams($db, $userId, $teamIds);

        foreach ($cards as &$card) {
            foreach ($card['teams'] as &$team) {
                $teamCard = $teamCards[$team['id']] ?? null;
                $votes = $teamCard['last']['total'] ?? 0;
                $team['hidden'] = $votes > 0 && $votes < Morale::MIN_VOTES;
                $team['average'] = $team['hidden'] ? null : ($teamCard['average'] ?? null);
                $team['status'] = $team['hidden'] ? 0 : ($teamCard['status'] ?? 0);
                $team['readable'] = in_array($team['id'], $readable, true);
            }
            unset($team);
        }
        unset($card);

        return $cards;
    }

    /**
     * The organizations needing attention first (their latest period below its usual range), then by name
     *
     * @param Entity[] $organizations
     * @param array $cards {@see getCards()}
     * @return Entity[]
     */
    public static function sortByAttention(array $organizations, array $cards): array
    {
        $below = function (Entity $organization) use ($cards): int {
            $periods = $cards[$organization->getId()]['periods'] ?? [];
            $last = $periods ? end($periods) : null;
            return $last !== null && $last['status'] < 0 ? 0 : 1;
        };
        usort($organizations, fn (Entity $a, Entity $b) => [$below($a), mb_strtolower($a->getName())]
            <=> [$below($b), mb_strtolower($b->getName())]);

        return $organizations;
    }

    /**
     * Generate the form to edit an organization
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
     * @throws \Core\Exception
     * @throws \ReflectionException
     */
    public function form(Request $request, Response $response, array $args): Response
    {
        return $this->renderForm($request, $response, $args, false);
    }

    /**
     * Generate the form to create an organization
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
     * @throws \Core\Exception
     * @throws \ReflectionException
     */
    public function formNew(Request $request, Response $response, array $args): Response
    {
        return $this->renderForm($request, $response, $args, true);
    }

    /**
     * The form, to create an organization or to edit it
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
     * @throws \Core\Exception
     * @throws \ReflectionException
     */
    private function renderForm(Request $request, Response $response, array $args, bool $new): Response
    {
        if ($new) {
            $title = _('Create a department');
            $resource = (new Entity([], true))
                ->setChartFilename('%%NAME%% Happiness.png');

            $orgTeams = null;
        } else {
            $resource = $request->getAttribute('resource');
            if (!$resource instanceof Entity) {
                throw new Runtime('\Organizations\Entity expected, got ' . get_debug_type($resource));
            }
            $title = $resource->getName();

            $id = (int) $args['id'];
            if ($resource->getId() !== $id) {
                throw new NotFound('Organization does not exist');
            }

            $mapper = new \OrganizationsTeams\Mapper($this->getModule('db'));
            $orgTeams = $mapper->getTeamsByOrganization($resource);
        }

        $userId = (int) $request->getAttribute('loggedUserId');
        $mapper = new \Teams\Mapper($this->getModule('db'));
        $userTeams = $mapper->getByUserId($userId);

        //--- The attached teams not the user's: kept, removed only if the user can read them (a TEAMS.ADMIN)
        $userTeamIds = array_map('intval', $userTeams->toArray('team_id'));
        $otherTeams = [];
        /** @var \Teams\Entity $team */
        foreach ($orgTeams ?? [] as $team) {
            if (!in_array($team->getId(), $userTeamIds, true)) {
                $otherTeams[] = $team;
            }
        }
        $readable = Morale::readableTeams($this->getModule('db'), $userId, array_map(fn ($team) => $team->getId(), $otherTeams));

        $this->getModule('view')->render($response, 'organization.html', [
            'page_title'   => $title,
            'organization' => $resource,
            'orgTeamsIds'  => $orgTeams ? $orgTeams->toArray('team_id') : [],
            'userTeams'    => $userTeams,
            'otherTeams'   => $otherTeams,
            'readable'     => $readable,
        ]);

        return $response;
    }

}