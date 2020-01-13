<?php
/**
 * Class Controller
 *
 * @package Teams
 */

namespace Teams;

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
     * @throws \Core\Exception\Range
     */
    public function getAll(Request $request, Response $response): Response
    {
        $this->getModule('logger')->addInfo('GET teams');

        $resource = $request->getAttribute('resource');

        $mapper = new \Surveys\Mapper($this->getModule('db'));

        /** @var $team Entity */
        foreach ($resource as $team) {
            try {
                $team->setAttribute('surveysInfo', $mapper->getStatisticsByTeamId($team->getId()));
            } catch (NotFound $e) {
                $this->getModule('logger')->addError("No surveys info for team #" . $team->getId());
            }
        }

        $this->getModule('view')->render($response, 'teams.html', [
            'page_title'   => _('My teams'),
            'teams'        => $resource,
            'updated_team' => $request->getQueryParams()['updated_team'] ?? null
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
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    public function form(Request $request, Response $response, array $args): Response
    {
        if ($args['operation'] !== 'new') {
            $resource = $request->getAttribute('resource');
            if (!$resource instanceof Entity) {
                throw new Runtime('\Teams\Entity expected, got ' . get_class($resource));
            }

            $team_id = (int)$args['team_id'];
            if ($resource->getId() !== $team_id) {
                throw new NotFound('Team does not exist');
            }

            $title = $resource->getName();
        } else {
            $title = _('Create a team');
            $resource = null;
        }

        $this->getModule('view')->render($response, 'team.html', [
            'page_title'   => $title,
            'team'         => $resource
        ]);

        return $response;
    }

}