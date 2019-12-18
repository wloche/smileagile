<?php
/**
 * Class Controller
 *
 * @package Teams
 */

namespace Teams;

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

        $this->getModule('view')->render($response, 'teams.html', [
            'page_title'   => _('My teams'),
            'teams'        => $resource
        ]);

        return $response;
    }

}