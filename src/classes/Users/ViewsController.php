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
use Core\Exception\Range;
use phpDocumentor\Reflection\DocBlock\Tags\Var_;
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
     * Authentication/Login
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
     * Signing up
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function signup(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'users.signup.html', [
            'page_title'    => _('Sign up'),
        ]);

        return $response;
    }

    /**
     * Email validation
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Range
     */
    public function emailValidation(Request $request, Response $response, array $args): Response
    {
        $uuid = $args['user_uuid'];

        try {
            $mapper = new Mapper($this->getModule('db'));
            $user = $mapper->getByUuid($uuid);
        } catch (NotFound $e) {
            $user = null;
        }

        if ($user->getIsActive()) {
            // Step 4: login
            return $response
                ->withHeader('Location', '/views/users/login')
                ->withStatus(302);
        }

        if ($user->getIsEmailValidated()) {
            // Step 3: login
            return $response
                ->withHeader('Location', '/views/users/activation')
                ->withStatus(302);
        }

        $this->getModule('view')->render($response, 'users.email-validation.html', [
            'page_title' => _('Email validation'),
            'user'       => $user
        ]);

        return $response;
    }

}
