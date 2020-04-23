<?php
/**
 * Class Controller
 *
 * @package Organizations
 */

namespace Organizations;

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
        $this->getModule('logger')->addInfo('GET teams');

        $resource = $request->getAttribute('resource');

        $this->getModule('view')->render($response, 'organizations.html', [
            'page_title'    => _('My organizations'),
            'organizations' => $resource,
            'updated_organization'  => CoreRequest::getQueryParam($request, 'updated_organization', CoreRequest::TYPE_INT)
        ]);

        return $response;
    }

}