<?php
/**
 * Class ViewsController
 *
 * @package Users
 */

declare(strict_types=1);

namespace Users;

use Core\Exception\NotFound;
use Core\Exception\Runtime;
use Core\Exception\Range;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class ViewsController
 *
 * @package Users
 */
class ViewsController extends \Core\Controller\Views
{

    /** @var int Account is not created / UUID no longer valid */
    public const ACCOUNT_NOT_CREATED = 1;
    /** @var int Account is only created: email has to be confirmed */
    public const ACCOUNT_EMAIL_NOT_VALIDATED = 2;
    /** @var int Email has been confirmed: waiting for admin's activation */
    public const ACCOUNT_EMAIL_VALIDATED = 3;
    /** @var int Account is active: the use can login */
    public const ACCOUNT_ACTIVE = 4;

    /**
     * Authentication/Login
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     */
    public function auth(Request $request, Response $response, array $args): Response
    {
        //--- A back_uri not to go back to (a sign-in page, an unknown page, another site): dropped from the address,
        //--- the password sign in (users.auth.js) reading it there; My teams once signed in
        $params = $request->getQueryParams();
        if (isset($params['back_uri']) && \SocialLogin\ViewsController::backUri($params['back_uri']) === null) {
            unset($params['back_uri']);
            $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

            return $response->withHeader('Location', '/views/users/auth' . ($query !== '' ? '?' . $query : ''))->withStatus(302);
        }

        //--- Connecting an AI assistant (the OAuth authorization): how to sign up and use it at once (Activation)
        $this->getModule('view')->render($response, 'users.auth.html', [
            'page_title'      => _('Authentication'),
            'account_deleted' => \Core\Request::getQueryParam($request, 'account_deleted', \Core\Request::TYPE_BOOL, false),
            'ai_assistant'    => Activation::isAiAssistantSignUp(\SocialLogin\ViewsController::backUri($params['back_uri'] ?? null)),
        ] + \SocialLogin\Views::signIn($request));

        return $response;
    }

    /**
     * Forgotten password
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     */
    public function forgottenPassword(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'users.forgotten-password.html', [
            'page_title' => _('Forgotten Password')
        ]);

        return $response;
    }

    /**
     * Reset password
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     * @throws \Exception
     */
    public function resetPassword(Request $request, Response $response, array $args): Response
    {
        $uuid = $args['user_uuid'];

        try {
            $mapper = new Mapper($this->getModule('db'));
            $user = $mapper->getByUuid($uuid);
            $tokenExpired = $user->isUpdatedOnExpired();
            if ($tokenExpired) {
                trigger_error(__METHOD__ . "($uuid): token expired", E_USER_WARNING);
            }
        } catch (NotFound $e) {
            trigger_error(__METHOD__ . "($uuid): " . $e->getMessage(), E_USER_WARNING);
            $tokenExpired = true;
        }

        $this->getModule('view')->render($response, 'users.reset-password.html', [
            'page_title' => _('Reset Password'),
            'token_expired' => $tokenExpired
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
            'page_title' => _('Signing up'),
            'restricted_domain_names' => \Ownership\Rules::getRestrictedDomainNames()
        ] + \SocialLogin\Views::signIn($request));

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
    public function accountWorkflow(Request $request, Response $response, array $args): Response
    {
        $uuid = $args['user_uuid'];

        try {
            $mapper = new Mapper($this->getModule('db'));
            $user = $mapper->getByUuid($uuid);
        } catch (NotFound $e) {
            $user = null;
        }

        $authPassed = \Core\Request::getQueryParam($request, 'auth-passed', \Core\Request::TYPE_BOOL, false);

        if ($user === null) {
            $state = self::ACCOUNT_NOT_CREATED;
        } else if ($user->getIsActive()) {
            //--- Active, and someone signed in: nothing left to do here ("already active, log in"), My teams
            if (\Auth\Jwt::loggedUserId($request) !== null) {
                return $response->withHeader('Location', \SocialLogin\ViewsController::LANDING)->withStatus(302);
            }
            $state = self::ACCOUNT_ACTIVE;
        } elseif ($user->getIsEmailValidated()) {
            $state = self::ACCOUNT_EMAIL_VALIDATED;
        } else {
            $state = self::ACCOUNT_EMAIL_NOT_VALIDATED;
        }

        $this->getModule('view')->render($response, 'users.account-workflow.html', [
            'page_title' => _('Email validation'),
            'state'      => $state,
            'authPassed' => $authPassed,
            'user'       => $user
        ]);

        return $response;
    }

    /**
     * Admin
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function getAll(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        $this->getModule('view')->render($response, 'users.html', [
            'page_title'   => _('Users administration'),
            'users'        => $resource,
            'updated_user' => \Core\Request::getQueryParam($request, 'updated_user', \Core\Request::TYPE_INT, null),
            'deleted_user' => \Core\Request::getQueryParam($request, 'deleted_user', \Core\Request::TYPE_INT, null),
            //--- Shown to the site administrators only (users.html): its reset is theirs
            'directory_reviewer' => (new \Admin\DirectoryReviewer($this->getModule('db')))->status(),
        ]);

        return $response;
    }

    /**
     * Update a user
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Range
     * @throws Runtime
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        return $this->form($request, $response, ['page_title' => _('Users administration'), 'current_user' => false]);
    }

    /**
     * View the current user
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Range
     * @throws Runtime
     */
    public function current(Request $request, Response $response, array $args): Response
    {
        return $this->form($request, $response, ['page_title' => _('My Profile'), 'current_user' => true]);
    }

    /**
     * Generic user form
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Range
     * @throws Runtime
     */
    private function form(Request $request, Response $response, $args): Response
    {
        /* @var $resource Entity */
        $resource = $request->getAttribute('resource');

        $mapper = new \Roles\Mapper($this->getModule('db'));
        $roles = $mapper->getByUserId($resource->getId());

        $teamsMapper = new \Teams\Mapper($this->getModule('db'));
        $teams = $teamsMapper->getByUserId($resource->getUserId());

        $organizationsMapper = new \Organizations\Mapper($this->getModule('db'));
        $organizations = $organizationsMapper->getByUserId($resource->getUserId());

        $this->getModule('view')->render($response, 'user.html', [
            'page_title'    => $args['page_title'],
            'current_user'     => $args['current_user'],
            'back_url'      => \Core\Request::getQueryParam($request, 'back_url'),
            'user'          => $resource,
            'all_roles'     => \Auth\Acl::getRoleLabels(),
            'user_roles'    => $roles,
            'teams'         => $teams,
            'organizations' => $organizations
        ] + ($args['current_user'] ? \SocialLogin\Views::profile($request, $this->getModule('db'), $resource) + [
            'deletion' => (new Deletion($this->getModule('db')))->plan($resource->getId()),
        ] : []));

        return $response;
    }

}
