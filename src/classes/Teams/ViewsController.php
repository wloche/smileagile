<?php
/**
 * Class Controller
 *
 * @package Teams
 */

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
        $resource = $request->getAttribute('resource');
        if ($resource instanceof Entities) {
            $mapper = new \Surveys\Mapper($this->getModule('db'));
            /** @var $team Entity */
            foreach ($resource as $team) {
                $team->setAttribute(
                    'ownership',
                    $team->getOwner($request->getAttribute('loggedUserId'))
                );

                try {
                    $stats = $mapper->getStatisticsByTeamId($team->getId());

                    if ((int) $stats['opened'] === 1) {
                        //--- One opened survey
                        $surveys = $mapper->getByTeamId($team->getId(), false);
                        $team->setAttribute('openedSurveyUuid', $surveys[0]->getUuid());
                    } else {
                        //--- No opened survey
                        $lastClosedSurvey = $mapper->getLast($team->getId(), true);

                        $votesMapper = new \Votes\Mapper($this->getModule('db'));
                        $stats['last_survey_uuid'] = $lastClosedSurvey->getUuid();
                        $stats['votes_on_last'] = $votesMapper->getCountBySurveyId($lastClosedSurvey->getSurveyId());
                    }
                    $team->setAttribute('surveysInfo', $stats);
                } catch (NotFound $e) {
                    $this->getModule('logger')->error("No surveys info for team #" . $team->getId());
                }
            }
        } else {
            $resource = null;
        }

        $userMapper = new \Users\Mapper($this->getModule('db'));
        $user = $userMapper->getById($request->getAttribute('loggedUserId'));

        $teamsMapper = new Mapper($this->getModule('db'));
        $sharedTeams = $teamsMapper->getByDomainName($user);

        $usersMapper = new \Users\Mapper($this->getModule('db'));
        foreach ($sharedTeams as $team) {
            $owners = $team->getOwners();
            $users = new \Users\Entities();
            foreach ($owners as $owner) {
                /** @var $owner \Ownership\Entity */
                $users->addEntity($usersMapper->getById($owner->getUserId()));
            }
            $team->setAttribute('owners', $users);
        }

        $this->getModule('view')->render($response, 'teams.html', [
            'page_title'   => _('My teams'),
            'teams'        => $resource,
            'shared_teams' => $sharedTeams,
            'updated_team' => CoreRequest::getQueryParam($request, 'updated_team', CoreRequest::TYPE_INT),
            'survey_op'    => CoreRequest::getQueryParam($request, 'survey_op', CoreRequest::TYPE_STRING),
            'base_url'     => CoreRequest::baseUrl($request),
        ]);

        return $response;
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
        if (isset($args['operation']) && $args['operation'] === 'new') {
            $title = _('Create a team');
            $resource = (new Entity([], true))
            ->setSurveyPattern('%%TEAM%% Sprint %%LAST+1%%')
            ->setChartFilename('%%TEAM%% Happiness.png');

            $userIds = [$request->getAttribute('loggedUserId')];
        } else {
            $resource = $request->getAttribute('resource');
            $title = $resource->getName();
            if (!$resource instanceof Entity) {
                throw new Runtime('\Teams\Entity expected, got ' . get_class($resource));
            }

            $team_id = (int) $args['team_id'];
            if ($resource->getId() !== $team_id) {
                throw new NotFound('Team does not exist');
            }

            $userIds = $resource->getOwners()->getUserIds($resource);
        }

        $usersMapper = new \Users\Mapper($this->getModule('db'));
        $this->getModule('view')->render($response, 'team.html', [
            'page_title' => $title,
            'team'       => $resource,
            'users'      => $usersMapper->getByIds($userIds)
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
        $title = $resource->getName();
        if (!$resource instanceof Entity) {
            throw new Runtime('\Teams\Entity expected, got ' . get_class($resource));
        }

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