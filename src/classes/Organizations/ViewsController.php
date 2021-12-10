<?php
/**
 * Class Controller
 *
 * @package Organizations
 */

namespace Organizations;

use Core\Exception\NotFound;
use Core\Request as CoreRequest;
use Core\Exception\Runtime;
//use Core\Exception\NotFound;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class Controller
 *
 * @package Organizations
 */
class ViewsController extends \Core\Controller\Views
{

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
        $resource = $request->getAttribute('resource');

        $this->getModule('view')->render($response, 'organizations.html', [
            'page_title'    => _('My organizations'),
            'organizations' => $resource,
            'updated_organization'  => CoreRequest::getQueryParam($request, 'updated_organization', CoreRequest::TYPE_INT)
        ]);

        return $response;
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
        if (isset($args['operation']) && $args['operation'] === 'new') {
            $title = _('Create an organization');
            $resource = (new Entity([], true))
                ->setChartFilename('%%NAME%% Happiness.png');

            $orgTeams = null;
        } else {
            $resource = $request->getAttribute('resource');
            if (!$resource instanceof Entity) {
                throw new Runtime('\Organizations\Entity expected, got ' . get_class($resource));
            }
            $title = $resource->getName();

            $id = (int) $args['id'];
            if ($resource->getId() !== $id) {
                throw new NotFound('Organization does not exist');
            }

            $mapper = new \OrganizationsTeams\Mapper($this->getModule('db'));
            $orgTeams = $mapper->getTeamsByOrganization($resource);
        }

        $mapper = new \Teams\Mapper($this->getModule('db'));
        $userTeams = $mapper->getByUserId($request->getAttribute('loggedUserId'));

        $this->getModule('view')->render($response, 'organization.html', [
            'page_title'   => $title,
            'organization' => $resource,
            'orgTeamsIds'  => $orgTeams ? $orgTeams->toArray('team_id') : [],
            'userTeams'    => $userTeams
        ]);

        return $response;
    }

}