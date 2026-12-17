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

    /** Account is not created / UUID no longer valid */
    public const int ACCOUNT_NOT_CREATED = 1;
    /** Account is only created: email has to be confirmed */
    public const int ACCOUNT_EMAIL_NOT_VALIDATED = 2;
    /** Email has been confirmed: waiting for admin's activation */
    public const int ACCOUNT_EMAIL_VALIDATED = 3;
    /** Account is active: the use can login */
    public const int ACCOUNT_ACTIVE = 4;

    /** The email to confirm: the form, from the email's link */
    public const string CONFIRMATION_FORM = 'form';

    /** The email to confirm: the link expired or already used */
    public const string CONFIRMATION_EXPIRED = 'expired';

    /** The email to confirm: sent, check the inbox (from the sign-in, the sign-up) */
    public const string CONFIRMATION_SENT = 'sent';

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

        //--- Someone signed in, the account active or the address an old one (a new uuid at each sign-in): nothing left
        //--- to do here, My teams
        if (($user === null || $user->getIsActive()) && \Auth\Jwt::loggedUserId($request) !== null) {
            return $response->withHeader('Location', \SocialLogin\ViewsController::LANDING)->withStatus(302);
        }

        if ($user === null) {
            $state = self::ACCOUNT_NOT_CREATED;
        } else if ($user->getIsActive()) {
            $state = self::ACCOUNT_ACTIVE;
        } elseif ($user->getIsEmailValidated()) {
            $state = self::ACCOUNT_EMAIL_VALIDATED;
        } else {
            $state = self::ACCOUNT_EMAIL_NOT_VALIDATED;
        }

        //--- The email to confirm: the form from the email's link (its token), else the email sent, Resend
        $token = '';
        $confirmation = null;
        if ($state === self::ACCOUNT_EMAIL_NOT_VALIDATED) {
            $emailConfirmation = new EmailConfirmation($this->getModule('db'));
            $token = \Core\Request::getQueryParam($request, 'token', \Core\Request::TYPE_STRING, '');
            if ($token !== '') {
                $confirmation = $emailConfirmation->isValid($user, $token) ? self::CONFIRMATION_FORM : self::CONFIRMATION_EXPIRED;
            } elseif ($emailConfirmation->isLegacy($user)) {
                //--- A link sent before the tokens: the account's UUID
                $confirmation = self::CONFIRMATION_FORM;
                $token = $user->getUuid();
            } else {
                $confirmation = self::CONFIRMATION_SENT;
            }
        }

        $this->getModule('view')->render($response, 'users.account-workflow.html', [
            'page_title'   => _('Email validation'),
            'state'        => $state,
            'authPassed'   => $authPassed,
            'user'         => $user,
            'confirmation' => $confirmation,
            'token'        => $confirmation === self::CONFIRMATION_FORM ? $token : '',
        ]);

        //--- An account's state, its email: never in a shared cache; an account's own page, never in the search engines
        //--- (robots.txt lets the platforms read it for its link's preview)
        return $response->withHeader('Cache-Control', \Auth\CacheControl::PRIVATE_NO_STORE)
            ->withHeader('X-Robots-Tag', 'noindex');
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
        if (!$resource instanceof Entities) {
            throw new Runtime('\Users\Entities expected, got ' . get_debug_type($resource));
        }
        //--- The tab and the search in the address: kept by the user's page's way back (user.html)
        $search = trim((string) \Core\Request::getQueryParam($request, 'q'));
        $listing = (new Listing($this->getModule('db')))
            ->list($resource, \Core\Request::getQueryParam($request, 'tab'), $search);

        $this->getModule('view')->render($response, 'users.html', [
            'page_title'   => _('Users administration'),
            'listing'      => $listing,
            'search'       => $search,
            'all_roles'    => \Auth\Acl::getRoleLabels(),
            'updated_user' => \Core\Request::getQueryParam($request, 'updated_user', \Core\Request::TYPE_INT, null),
            'deleted_user' => \Core\Request::getQueryParam($request, 'deleted_user', \Core\Request::TYPE_INT, null),
            //--- Shown to the site administrators only (users.html): its reset is theirs
            'directory_reviewer' => (new \Admin\DirectoryReviewer($this->getModule('db')))->status(),
            'oauth_clients'      => (new \OAuth\Repositories\ClientRepository($this->getModule('db')))->listConfidential(),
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
        /* @var $resource Entity */
        $resource = $request->getAttribute('resource');

        //--- An administrator's own page: My Profile
        if ($resource->getId() === $request->getAttribute('loggedUserId')) {
            return $response->withHeader('Location', '/views/users/current')->withStatus(302);
        }

        $db = $this->getModule('db');
        $this->getModule('view')->render($response, 'user.html', [
            'page_title'   => $resource->getFirstName() . ' ' . $resource->getLastName(),
            'back_url'     => (string) \Core\Request::getQueryParam($request, 'back_url'),
            'user'         => $resource,
            'all_roles'    => \Auth\Acl::getRoleLabels(),
            'user_roles'   => (new \Roles\Mapper($db))->getByUserId($resource->getId()),
            'has_password' => $resource->hasPassword(),
            'identities'   => (new \SocialLogin\Mapper($db))->getByUserId($resource->getId()),
            'deletion'     => (new Deletion($db))->plan($resource->getId()),
        ] + $this->owned($resource));

        return $response;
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
        /* @var $resource Entity */
        $resource = $request->getAttribute('resource');

        $this->getModule('view')->render($response, 'user.profile.html', [
            'page_title'   => _('My Profile'),
            'user'         => $resource,
            'has_password' => $resource->hasPassword(),
            'deletion'     => (new Deletion($this->getModule('db')))->plan($resource->getId()),
        ] + \SocialLogin\Views::profile($request, $this->getModule('db'), $resource) + $this->owned($resource));

        return $response;
    }

    /**
     * What a user owns: their teams and departments
     *
     * @param Entity $user
     *
     * @return array{teams: \Teams\Entities, organizations: \Organizations\Entities}
     *
     * @throws Range
     * @throws Runtime
     */
    private function owned(Entity $user): array
    {
        return [
            'teams'         => (new \Teams\Mapper($this->getModule('db')))->getByUserId($user->getUserId()),
            'organizations' => (new \Organizations\Mapper($this->getModule('db')))->getByUserId($user->getUserId()),
        ];
    }

}
