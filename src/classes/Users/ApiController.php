<?php
/**
 * Class ApiController
 *
 * @see https://blog.logrocket.com/how-to-secure-a-rest-api-using-jwt-7efd83e71432/
 * @see https://github.com/lcobucci/jwt/blob/3.3/README.md
 *
 * @package Users
 */

declare(strict_types=1);

namespace Users;

use Core\Exception\Conflict;
use Core\Exception\BadRequest;
use Core\Exception\Forbidden;
use Core\Exception\NotImplemented;
use Core\Exception\Range;
use Core\Exception\Runtime;

use Core\Locale;
use Core\Middleware\Localization;

use Core\Message\EmailValidation;
use Core\Message\ActivatedAccount;

use Core\Patch;
use Core\Settings;
use HansOtt\PSR7Cookies\InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

use HansOtt\PSR7Cookies\SetCookie;

use Core\Env;
use Auth\Jwt;
use Core\Exception\NotFound;

/**
 * Class ApiController
 *
 * @package Users
 */
class ApiController extends \Core\Controller\Api
{

    /**
     * Authenticate a user
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws BadRequest
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\Env
     */
    public function auth(Request $request, Response $response, array $args): Response
    {
        //---- Check the user credentials
        $this->getModule('logger')->addInfo(__CLASS__ . '::' . __METHOD__);
        $parsedBody = \Core\Request::getParsedBody($request);

        $user = $this->getCheckUserEmailPassword($parsedBody);

        if (!$user->getIsEmailValidated()) {
            $this->getModule('logger')->addError('User email not checked');

            $response->getBody()->write(json_encode([ 'location' => '/views/guest/bugs' ]));
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(416);
        }

        if (!$user->getIsActive()) {
            $this->getModule('logger')->addError('User is not active');

            $response->getBody()->write(json_encode([ 'location' => '/views/users/account-workflow/' . $user->getUuid() ]));
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(416);
        }

        //--- Update connected_on
        $mapper = new Mapper($this->getModule('db'));
        $mapper->updateConnectedOn($user);

        //--- Generate the JWT
        $jwt = (new Jwt($request))
            ->withUser($user)
            ->withDb($this->getModule('db'));

        try {
            //--- Set the token cookie, server side
            // Set a cookie with custom values.
            $cookie = new SetCookie(
                'token',
                (string) $jwt,
                time() + Settings::getInstance()->jwt->expiration,
                '/',
                '',
                !Env::isDev(),
                true,
                'strict'
            );
            $response = $cookie->addToResponse($response);

            //--- Set the user's language
            $locales = Locale::parseHttpAcceptLanguage($user->getLanguage());
            Locale::setLocale($locales);

            //--- Set the lang cookie, server side
            $cookie = \Core\Middleware\Localization::setCookie($user->getLanguage());
            $response = $cookie->addToResponse($response);
        } catch (InvalidArgumentException $e) {
            $this->getModule('logger')->addError($e->getMessage());
            throw new Runtime('Cannot set the cookie');
        }

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(201);
    }

    /**
     * Log out a user
     *
     * Basically, discard the `token` cookie :)
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     * @throws Runtime
     */
    public function logout(Request $request, Response $response, array $args): Response
    {
        try {
            // Set a cookie to delete a cookie.
            $tokenCookie = new SetCookie(
                'token',
                'deleted',
                1,
                '/',
                '',
                !Env::isDev(),
                true,
                'strict'
            );
            $response = $tokenCookie->addToResponse($response);
            $response = Localization::unsetCookie()->addToResponse($response);

        } catch (InvalidArgumentException $e) {
            $this->getModule('logger')->addError($e->getMessage());
            throw new Runtime('Cannot delete the lang cookie');
        }

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(201);
    }

    /**
     * If the UUID, Email and Password are valid, update 'is_email_validated' to `true`
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws BadRequest
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\Env
     */
    public function emailValidation(Request $request, Response $response, array $args): Response
    {
        //---- Check the user credentials
        $this->getModule('logger')->addInfo(__CLASS__ . '::' . __METHOD__);
        $parsedBody = \Core\Request::getParsedBody($request);

        //--- Check via email and credentials
        $user = $this->getCheckUserEmailPassword($parsedBody);

        //-- Passed: check uuid/token
        if ($user->getUuid() !== $parsedBody['uuid']) {
            $this->getModule('logger')->addError('Uuid not matching');
            throw new NotFound('Credentials error' . (Env::isDev() ? ' #UUID' : ''));
        }

        $mapper = new Mapper($this->getModule('db'));
        $mapper->setIsEmailValidated($user, true);

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(200);
    }

    /**
     * Get a user via the email and password
     *
     * @param $parsedBody
     * @return Entity
     * @throws NotFound
     * @throws \Core\Exception\Env
     * @throws Runtime
     * @throws Range
     */
    private function getCheckUserEmailPassword($parsedBody): Entity
    {
        try {
            $mapper = new Mapper($this->getModule('db'));
            $user = $mapper->getByEmail($parsedBody['email']);
        } catch (NotFound $e) {
            $this->getModule('logger')->addError('Could not fetch user by email');
            throw new NotFound('Credentials error' . (Env::isDev() ? ' #email' : ''));
        }

        if (!$user->checkPassword($parsedBody['password'])) {
            $this->getModule('logger')->addError('Password not matching');
            throw new NotFound('Credentials error' . (Env::isDev() ? ' #password' : ''));
        }

        return $user;
    }

    /**
     * Generate a password
     *
     * !!!WARNING!!! BACKDOOR ONLY. WILL BE REMOVED AS SOON AS A PROPER USER ADMINISTRATION IS DONE!!!
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws BadRequest
     * @throws Env
     * @throws Runtime
     * @throws Range
     * @throws \Core\Exception\Env
     */
    public function password(Request $request, Response $response, array $args): Response
    {
        //---- Check the user credentials
        $this->getModule('logger')->addInfo(__CLASS__ . '::' . __METHOD__);
        $parsedBody = \Core\Request::getParsedBody($request);
        (new Entity(['email' => 'will@loche.info', 'hash' => '***']))->computeHash($parsedBody['password']);
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(200);
    }

    /**
     * Create a User
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws BadRequest
     * @throws Conflict
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\Env
     */
    public function create(Request $request, Response $response, array $args): Response
    {
        $this->getModule('logger')->addInfo("POST user");

        /* @var $parsedBody \Core\Patches */
        $parsedBody = \Core\Request::getParsedBody($request);

        $user = new Entity($parsedBody);

        try {
            $mapper = new Mapper($this->getModule('db'));
            $user->computeHash($parsedBody['password']);
            $newTeam = $mapper->save($user);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new Conflict('User already exist');
            }

            throw $e;
        }

        //--- Send validation email
        $message = new EmailValidation($request, EmailValidation::TRANSPORT_EMAIL);
        $message
            ->setToUSer($user)
            ->send();

        $response->getBody()->write($newTeam->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
    }

    /**
     * Update a user
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     *
     * @throws BadRequest
     * @throws Conflict
     * @throws NotFound
     * @throws NotImplemented
     * @throws Range
     * @throws Runtime
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Teams\User expected, got ' . get_class($resource));
        }

        $user_id = (int) $args['user_id'];
        if ($resource->getId() !== $user_id) {
            throw new NotFound('User does not exist');
        }

        /* @var $resource Entity */
        $parsedBody = \Core\Request::getParsedBody($request);
        $user = $resource->fromArray($parsedBody);
        try {
            $mapper = new Mapper($this->getModule('db'));
            $newUser = $mapper->update($user);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new Conflict('User already exist');
            }

            throw $e;
        }

        try {
            $roles = new \Roles\Entities();
            foreach ($parsedBody['roles'] as $role) {
                $roles->addEntity(new \Roles\Entity(['user_id' => $user->getUserId(), 'role' => $role]));
            }
            $mapper = new \Roles\Mapper($this->getModule('db'));
            $newRoles = $mapper->update($roles);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new Conflict('Error updating the roles');
            }

            throw $e;
        }

        $response->getBody()->write($newUser->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }

    /**
     * Patch
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws BadRequest
     * @throws NotFound
     * @throws NotImplemented
     * @throws Range
     * @throws Runtime
     */
    public function patch(Request $request, Response $response, array $args): Response
    {
        $user_id = $args['user_id'];

        /* @var $parsedBody \Core\Patches */
        $parsedBody = \Core\Request::getParsedBody($request);

        $this->getModule('logger')->addInfo("UPDATE user #$user_id");

        try {
            $mapper = new Mapper($this->getModule('db'));
            $user = $mapper->getById($user_id);
        } catch (NotFound $e) {
            $this->getModule('logger')->addError("PATCH user #$user_id does not exist");
            throw new NotFound('User does not exist');
        }

        $this->getModule('logger')->addInfo("PATCH user #{$user->getUserId()}");

        /** @var $patch Patch */
        foreach ($parsedBody as $patch) {
            if ($patch->getOp() !== Patch::OP_REPLACE) {
                throw new NotImplemented('Operation ' . $patch->getOp() . ' is not supported');
            }

            try {
                $user->set($patch->getPath(), $patch->getValue());
            } catch (NotImplemented $e) {
                throw new NotImplemented('Path ' . $patch->getPath() . ' is not supported');
            }

            if ($patch->getPath() === '/is_active') {
                $mapper->setIsActive($user, (bool) $patch->getValue());

                if ((bool) $patch->getValue()) {
                    //--- Send activated email
                    $message = new ActivatedAccount($request, ActivatedAccount::TRANSPORT_EMAIL);
                    $message
                        ->setToUSer($user)
                        ->send();
                }
            }
        }

        $mapper->update($user);
        $response->getBody()->write($user->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
    }

}