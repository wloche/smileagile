<?php
/**
 * Class ViewsController
 *
 * @package Users
 */

declare(strict_types=1);

namespace Users;

use Core\Exception\Conflict;
use Core\Exception\NotFound;
use Core\Exception\Runtime;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class ViewsController
 *
 * @package Users
 */
class ViewsController extends \Core\Controller\Views
{

    /**
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict Survey is closed
     * @throws NotFound Survey does not exist
     * @throws Runtime  Missing {survey_id} in the path
     */
    public function auth(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'users.auth.html', [
            'page_title'    => _('Authentication'),
        ]);

        return $response;
    }

    /**
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict Survey is closed
     * @throws NotFound Survey does not exist
     * @throws Runtime  Missing {survey_id} in the path
     */
    public function signup(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'users.signup.html', [
            'page_title'    => _('Sign up'),
        ]);

        return $response;
    }

    public function check(Request $request, Response $response, array $args): Response
    {
        $response->getBody()->write('All Good?');
        return $response;
    }

}
