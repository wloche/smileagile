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

use Core\Exception\Conflict       as ConflictException;
use Core\Exception\BadRequest     as BadRequestException;
use Core\Exception\Forbidden      as ForbiddenException;
use Core\Exception\NotImplemented as NotImplementedException;
use Core\Exception\Range          as RangeException;
use Core\Exception\Runtime        as RuntimeException;
use Core\Exception\NotFound       as NotFoundException;
use Core\Exception\Env            as EnvException;
use Core\Exception\Dev            as DevException;

use Core\Exception\Unprocessable;
use Core\Exception\TooManyRequests;
use Core\Message\ForgottenPassword;
use Core\Middleware\Localization;

use Core\Message\EmailValidation;
use Core\Message\ActivatedAccount;

use Core\Patch;
use Core\Settings;
use Fig\Http\Message\StatusCodeInterface;
use HansOtt\PSR7Cookies\InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

use HansOtt\PSR7Cookies\SetCookie;

use Core\Env;
use OpenApi\Spec as OAS;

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
     * @throws BadRequestException
     * @throws NotFoundException
     * @throws RangeException
     * @throws RuntimeException
     * @throws \Core\Exception\Env
     * @throws \DI\DependencyException
     * @throws \DI\NotFoundException
     *
     * @uses \Auth\Session::start()
     */
    #[OAS\Operation\Post(
        path: '/api/users/auth',
        operationId: 'signIn',
        summary: 'Sign in',
        description: 'The login token in the `token` cookie (`Set-Cookie`): send it back as that cookie, or in the `Authorization` header (`Bearer`, then the token)',
        security: [],
        tags: ['Account'],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(ref: '#/components/schemas/Credentials')),
        responses: [
            new OAS\Response(response: 204, description: 'Signed in', headers: [new OAS\Header(header: 'Set-Cookie', description: 'The `token` cookie: the login token', schema: new OAS\Schema(type: 'string'))]),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 404, description: 'Wrong email or password', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 416, description: 'The email not validated, or the account not activated yet', content: new OAS\MediaType\Json(ref: '#/components/schemas/AccountWorkflow')),
            new OAS\Response(response: 429, description: 'Too many failed sign-ins for this email or from this address: retry after `Retry-After` seconds', headers: [new OAS\Header(header: 'Retry-After', description: 'Seconds', schema: new OAS\Schema(type: 'integer'))], content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function auth(Request $request, Response $response, array $args): Response
    {
        //---- Check the user credentials
        $parsedBody = \Core\Request::getParsedBody($request);

        $user = $this->getCheckUserEmailPassword($request, $parsedBody);

        if (!$user->getIsEmailValidated()) {
            $this->getModule('logger')->error('User email not checked');

            //--- The account workflow: the email to validate
            $response->getBody()->write(json_encode([ 'location' => '/views/users/account-workflow/' . $user->getUuid() ]));
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(416);
        }

        if (!$user->getIsActive()) {
            $this->getModule('logger')->error('User is not active');

            $response->getBody()->write(json_encode([ 'location' => '/views/users/account-workflow/' . $user->getUuid() ]));
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(416);
        }

        //--- connected_on, the token cookie (JWT) and the user's language
        $response = \Auth\Session::start($request, $response, $user, $this->getModule('db'));

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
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
     * @throws RuntimeException
     */
    #[OAS\Operation\Delete(
        path: '/api/users/auth',
        operationId: 'signOut',
        summary: 'Sign out',
        description: 'The `token` cookie cleared',
        security: [],
        tags: ['Account'],
        responses: [
            new OAS\Response(response: 204, description: 'Signed out'),
        ],
    )]
    public function logout(Request $request, Response $response, array $args): Response
    {
        try {
            $response = \Auth\Session::clear($response);
            $response = Localization::unsetCookie()->addToResponse($response);

        } catch (InvalidArgumentException $e) {
            $this->getModule('logger')->error($e->getMessage());
            throw new RuntimeException('Cannot delete the lang cookie');
        }

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * The email confirmed: the link's token (Users\EmailConfirmation, single use, a week), the account's email and
     * password
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws BadRequestException
     * @throws EnvException
     * @throws NotFoundException
     * @throws RangeException
     * @throws RuntimeException
     */
    #[OAS\Operation\Post(
        path: '/api/users/email-validation',
        operationId: 'validateEmail',
        summary: "Validate an account's email",
        description: "From the confirmation email's link: its token, single use, valid for a week (a new email, Resend, replaces it)",
        security: [],
        tags: ['Account'],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(
            required: ['token', 'email', 'password'],
            properties: [
                new OAS\Property(property: 'token', schema: new OAS\Schema(type: 'string', description: "The link's")),
                new OAS\Property(property: 'email', schema: new OAS\Schema(type: 'string', format: 'email')),
                new OAS\Property(property: 'password', schema: new OAS\Schema(type: 'string', format: 'password')),
            ],
        )),
        responses: [
            new OAS\Response(response: 204, description: 'Validated'),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 404, description: 'Wrong credentials, or the link expired or already used', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
            new OAS\Response(response: 429, description: 'Too many failed sign-ins for this email or from this address: retry after `Retry-After` seconds', headers: [new OAS\Header(header: 'Retry-After', description: 'Seconds', schema: new OAS\Schema(type: 'integer'))], content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function emailValidation(Request $request, Response $response, array $args): Response
    {
        //---- Check the user credentials
        $this->getModule('logger')->info(__CLASS__ . '::' . __METHOD__);
        $parsedBody = \Core\Request::getParsedBody($request);

        //--- Check via email and credentials
        $user = $this->getCheckUserEmailPassword($request, $parsedBody);

        //--- The link's token (a page loaded before the tokens: its `uuid`)
        $token = $parsedBody['token'] ?? $parsedBody['uuid'] ?? '';
        $confirmation = new EmailConfirmation($this->getModule('db'));
        if (!is_string($token) || !$confirmation->isValid($user, $token)) {
            $this->getModule('logger')->error('Email confirmation: the link expired, already used, or not the account\'s');
            throw new NotFoundException('Credentials error' . (!Env::isProd() ? ' #TOKEN' : ''));
        }
        $confirmation->consume($user->getId());

        $mapper = new Mapper($this->getModule('db'));
        $wasValidated = (bool) $user->getIsEmailValidated();
        $mapper->setIsEmailValidated($user, true);

        //--- Now awaiting the activation: the administrators told, once (not at the bare sign-up: a typo, a bot)
        if (!$wasValidated && !$user->getIsActive()) {
            (new NewAccountNotice($this->getModule('db'), $this->getModule('logger')))
                ->send($request, $user, \Core\Message\NewAccount::KIND_AWAITING, \Core\Message\NewAccount::METHOD_EMAIL);
        }

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * Get a user via the email and password; the failed attempts limited (SignInAttempts), an unknown email as a known one
     *
     * @param Request $request Its IP
     * @param mixed $parsedBody The request's body: its email and password, texts (otherwise, as wrong credentials)
     * @return Entity
     * @throws NotFoundException Wrong credentials
     * @throws TooManyRequests Too many failed attempts: the password not checked
     * @throws EnvException
     * @throws RangeException
     */
    private function getCheckUserEmailPassword(Request $request, #[\SensitiveParameter] mixed $parsedBody): Entity
    {
        //--- An email and a password, texts: otherwise, as wrong credentials
        $email = is_array($parsedBody) && is_string($parsedBody['email'] ?? null) ? $parsedBody['email'] : '';
        $password = is_array($parsedBody) && is_string($parsedBody['password'] ?? null) ? $parsedBody['password'] : '';

        //--- Too many failures: refused before the password is checked
        $attempts = new SignInAttempts($this->getModule('db'));
        $ip = \Core\Request::clientIp($request);
        $wait = $attempts->secondsBeforeSignIn($email, $ip);
        if ($wait > 0) {
            $this->getModule('logger')->warning("Sign-in limited, too many failures (IP $ip): retry in {$wait}s");
            throw (new TooManyRequests('Too many failed sign-ins: retry later'))->setRetryAfter($wait);
        }

        try {
            $mapper = new Mapper($this->getModule('db'));
            $user = $mapper->getByEmail($email);
        } catch (NotFoundException $e) {
            $attempts->failed($email, $ip);
            $this->getModule('logger')->debug('Could not fetch user by email: ' . $email);
            throw new NotFoundException('Credentials error' . (!Env::isProd() ? ' #email' : ''));
        }

        if ($password === '' || !$user->checkPassword($password)) {
            $attempts->failed($email, $ip);
            $this->getModule('logger')->debug('Password not matching: ' . $email);
            throw new NotFoundException('Credentials error' . (!Env::isProd() ? ' #password' : ''));
        }
        $attempts->succeeded($email, $ip);

        return $user;
    }

    /**
     * The confirmation email again: a new link, the previous one no longer valid; one every 5 minutes at most
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws ConflictException
     * @throws NotFoundException
     * @throws RuntimeException
     */
    #[OAS\Operation\Post(
        path: '/api/users/email-validation/resend',
        operationId: 'resendEmailValidation',
        summary: 'Resend the confirmation email',
        description: 'A new link (the previous one no longer valid), to the account\'s email; one every 5 minutes at most',
        security: [],
        tags: ['Account'],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(
            required: ['uuid'],
            properties: [new OAS\Property(property: 'uuid', schema: new OAS\Schema(ref: '#/components/schemas/Uuid', description: 'The account workflow page\'s'))],
        )),
        responses: [
            new OAS\Response(response: 204, description: 'Sent'),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 409, description: 'The email already confirmed', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 429, description: 'Sent less than 5 minutes ago: retry after `Retry-After` seconds', headers: [new OAS\Header(header: 'Retry-After', description: 'Seconds', schema: new OAS\Schema(type: 'integer'))]),
        ],
    )]
    public function resendEmailValidation(Request $request, Response $response, array $args): Response
    {
        $parsedBody = \Core\Request::getParsedObject($request);
        $uuid = is_string($parsedBody['uuid'] ?? null) ? $parsedBody['uuid'] : '';

        $user = (new Mapper($this->getModule('db')))->getByUuid($uuid);
        if ($user->getIsEmailValidated()) {
            throw new ConflictException('The email is already confirmed');
        }

        $confirmation = new EmailConfirmation($this->getModule('db'));
        $wait = $confirmation->secondsBeforeResend($user->getId());
        if ($wait > 0) {
            return $response->withHeader('Retry-After', (string) $wait)->withStatus(StatusCodeInterface::STATUS_TOO_MANY_REQUESTS);
        }

        //--- The new link stored once its email is sent: not sent (SES, or the dev stacks' Mailpit, failing), an error
        // said, the previous link still valid, Resend not delayed
        $token = EmailConfirmation::newToken();
        try {
            (new EmailValidation($request, EmailValidation::TRANSPORT_EMAIL))
                ->setToken($token)
                ->setToUSer($user)
                ->send();
        } catch (RuntimeException $e) {
            trigger_error(__METHOD__ . "(user #{$user->getId()}): " . $e->getMessage(), E_USER_WARNING);
            throw $e;
        }
        $confirmation->store($user->getId(), $token);

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * If the email is valid, generate a new uuid and send out an email
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws BadRequestException
     * @throws NotFoundException
     * @throws RangeException
     * @throws RuntimeException
     * @throws DevException
     */
    #[OAS\Operation\Post(
        path: '/api/users/forgotten-password',
        operationId: 'forgottenPassword',
        summary: 'Forgotten password',
        description: 'An email with a link to set a new password, when the account exists, one every 5 minutes at most; the same answer otherwise',
        security: [],
        tags: ['Account'],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(
            required: ['email'],
            properties: [new OAS\Property(property: 'email', schema: new OAS\Schema(type: 'string', format: 'email'))],
        )),
        responses: [
            new OAS\Response(response: 204, description: 'Done'),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
        ],
    )]
    public function forgottenPassword(Request $request, Response $response, array $args): Response
    {
        $parsedBody = \Core\Request::getParsedObject($request);
        $email = is_string($parsedBody['email'] ?? null) ? $parsedBody['email'] : '';

        //--- One email every few minutes per account: the same answer (it doesn't say whether one was sent)
        $attempts = new SignInAttempts($this->getModule('db'));
        if ($attempts->secondsBeforeReset($email) > 0) {
            $this->getModule('logger')->info('Forgotten password: an email sent less than ' . SignInAttempts::RESET_DELAY . 's ago, none sent');
            return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
        }

        try {
            $mapper = new Mapper($this->getModule('db'));
            $user = $mapper->getByEmail($email);
        } catch (NotFoundException $e) {
            trigger_error(__METHOD__ . "($email): " . $e->getMessage(), E_USER_WARNING);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
        }

        $user = $mapper->update($user->resetUuid());

        //--- The reset link only goes by email: the response never says anything about the user, nor whether it exists
        try {
            (new ForgottenPassword($request, EmailValidation::TRANSPORT_EMAIL))
                ->setToUSer($user)
                ->send();
            $attempts->resetSent($email, \Core\Request::clientIp($request));
        } catch (RuntimeException $e) {
            trigger_error(__METHOD__ . "(user #{$user->getId()}): " . $e->getMessage(), E_USER_WARNING);
        }

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * Reset password
     *
     * Return StatusCodeInterface::STATUS_UNAUTHORIZED if not found or token is expired
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     * @throws \Exception
     */
    #[OAS\Operation\Post(
        path: '/api/users/reset-password/{user_uuid}',
        operationId: 'resetPassword',
        summary: 'Set a new password',
        description: "From the forgotten password email's link",
        security: [],
        tags: ['Account'],
        parameters: [new OAS\Parameter(name: 'user_uuid', description: "The link's", in: 'path', required: true, schema: new OAS\Schema(ref: '#/components/schemas/Uuid'))],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(
            required: ['email', 'password', 'password_confirm'],
            properties: [
                new OAS\Property(property: 'email', schema: new OAS\Schema(type: 'string', format: 'email')),
                new OAS\Property(property: 'password', schema: new OAS\Schema(type: 'string', format: 'password', minLength: PasswordPolicy::MIN_LENGTH, maxLength: PasswordPolicy::MAX_LENGTH, description: PasswordPolicy::DESCRIPTION)),
                new OAS\Property(property: 'password_confirm', schema: new OAS\Schema(type: 'string', format: 'password')),
            ],
        )),
        responses: [
            new OAS\Response(response: 204, description: 'The password set'),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, description: 'An unknown or expired link, another email, or the passwords different'),
        ],
    )]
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
        } catch (NotFoundException $e) {
            trigger_error(__METHOD__ . "($uuid): " . $e->getMessage(), E_USER_WARNING);
            $tokenExpired = true;
        }

        if ($tokenExpired) {
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(StatusCodeInterface::STATUS_UNAUTHORIZED);
        }

        //--- Check the email is consistent
        $parsedBody = \Core\Request::getParsedObject($request);
        if (($parsedBody['email'] ?? null) !== $user->getEmail()) {
            trigger_error(__METHOD__ . "($uuid): Wrong email", E_USER_WARNING);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(StatusCodeInterface::STATUS_UNAUTHORIZED);
        }

        //--- Check the passwords are consistent
        $password = self::validPassword($parsedBody, $user->getEmail());
        if ($password !== ($parsedBody['password_confirm'] ?? null)) {
            trigger_error(__METHOD__ . "($uuid): Not same passwords", E_USER_WARNING);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(StatusCodeInterface::STATUS_UNAUTHORIZED);
        }

        //--- Actually update the password (hash)
        $newUser = $user->resetUuid();
        $newUser->computeHash($password);
        $mapper->updatePassword($newUser);

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * Set a password
     *
     * !!!WARNING!!! BACKDOOR ONLY. Can only be used locally to set the initial user
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws BadRequestException
     * @throws EnvException
     * @throws NotFoundException
     * @throws NotImplementedException
     * @throws RangeException
     * @throws RuntimeException
     */
    #[OAS\Operation\Patch(
        path: '/api/users/{user_id}/password',
        operationId: 'setUserPassword',
        summary: "Set a user's password",
        description: "JSON Patch, `replace` on `/`, the password as its value: the sign-up's rules (a refusal names its rule)",
        security: [],
        tags: [\ApiDocs\Spec::SERVER_ONLY],
        parameters: [new OAS\Parameter(name: 'user_id', in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(type: 'array', items: new OAS\Schema\Items(ref: '#/components/schemas/Patch'))),
        responses: [
            new OAS\Response(response: 204, description: 'The password set'),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 501, ref: '#/components/responses/NotImplemented'),
        ],
    )]
    public function setPassword(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new RuntimeException('\Users\Entity expected, got ' . get_debug_type($resource));
        }

        $parsedBody = \Core\Request::getParsedBody($request);

        /** @var Patch $patch */
        foreach ($parsedBody as $patch) {
            if ($patch->getOp() !== Patch::OP_REPLACE) {
                throw new NotImplementedException('Operation ' . $patch->getOp() . ' is not supported');
            }

            switch ($patch->getPath()) {
                case '/':
                    //--- Actually update the password (hash)
                    $newUser = $resource->resetUuid();
                    $newUser->computeHash(self::validPassword(['password' => $patch->getValue()], $resource->getEmail()));
                    $mapper = new Mapper($this->getModule('db'));
                    $mapper->updatePassword($newUser);
                    break;
                default:
                    throw new NotImplementedException('Path ' . $patch->getPath() . ' is not supported');
            }
        }

        return $response
            ->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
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
     * @throws BadRequestException
     * @throws EnvException
     * @throws RuntimeException
     * @throws RangeException
     * @throws EnvException
     */
    #[OAS\Operation\Post(
        path: '/backdoor/password',
        operationId: 'checkPassword',
        summary: 'Check a password',
        description: 'The rules a new password follows (an optional `email`, the account\'s: not in the password)',
        security: [],
        tags: [\ApiDocs\Spec::SERVER_ONLY],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(
            required: ['password'],
            properties: [new OAS\Property(property: 'password', schema: new OAS\Schema(type: 'string', format: 'password', minLength: PasswordPolicy::MIN_LENGTH, maxLength: PasswordPolicy::MAX_LENGTH, description: PasswordPolicy::DESCRIPTION))],
        )),
        responses: [
            new OAS\Response(response: 200, description: 'Valid'),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function password(Request $request, Response $response, array $args): Response
    {
        //---- Check the user credentials
        $this->getModule('logger')->info(__CLASS__ . '::' . __METHOD__);
        $parsedBody = \Core\Request::getParsedBody($request);

        (new Entity(
            [
                'firstname' => 'Wil',
                'lastname'  => 'Loche',
                'email'     => 'will@loche.info',
                'plan'      => 'beta'
            ]
        ))->computeHash(self::validPassword($fields = \Core\Request::getParsedObject($request), is_string($fields['email'] ?? null) ? $fields['email'] : null));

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
     * @throws BadRequestException
     * @throws ConflictException
     * @throws RangeException
     * @throws RuntimeException
     * @throws EnvException
     * @throws DevException
     */
    #[OAS\Operation\Post(
        path: '/api/users',
        operationId: 'signUp',
        summary: 'Sign up',
        description: 'An email to validate, then an administrator activates the account',
        security: [],
        tags: ['Account'],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(
            required: ['email', 'password', 'firstname', 'lastname'],
            properties: [
                new OAS\Property(property: 'email', schema: new OAS\Schema(type: 'string', format: 'email')),
                new OAS\Property(property: 'password', schema: new OAS\Schema(type: 'string', format: 'password', minLength: PasswordPolicy::MIN_LENGTH, maxLength: PasswordPolicy::MAX_LENGTH, description: PasswordPolicy::DESCRIPTION)),
                new OAS\Property(property: 'firstname', schema: new OAS\Schema(type: 'string')),
                new OAS\Property(property: 'middlename', schema: new OAS\Schema(type: 'string')),
                new OAS\Property(property: 'lastname', schema: new OAS\Schema(type: 'string')),
                new OAS\Property(property: 'language', schema: new OAS\Schema(type: 'string', enum: ['en-US', 'fr-FR'])),
            ],
        )),
        responses: [
            new OAS\Response(response: 201, description: 'The account created', content: new OAS\MediaType\Json(ref: '#/components/schemas/User')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 409, description: 'An account with this email exists', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
        ],
    )]
    public function create(Request $request, Response $response, array $args): Response
    {
        $parsedBody = \Core\Request::getParsedObject($request);

        //--- An email's shape, checked here too (the forms' check is loose)
        if (!is_string($parsedBody['email'] ?? null) || filter_var($parsedBody['email'], FILTER_VALIDATE_EMAIL) === false) {
            throw new BadRequestException('"email" is not a valid email');
        }

        //--- A sign up's fields only: never its state (active, email validated), plan, UUID nor API key
        $user = new Entity(array_intersect_key($parsedBody, array_flip(['email', 'firstname', 'middlename', 'lastname', 'language'])));
        $user->computeHash(self::validPassword($parsedBody, $parsedBody['email']));

        try {
            $mapper = new Mapper($this->getModule('db'));
            $newUser = $mapper->save($user);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new ConflictException('User already exist');
            }

            throw $e;
        }

        try {
            //--- The confirmation email, its link's token
            $message = new EmailValidation($request, EmailValidation::TRANSPORT_EMAIL);
            $message
                ->setToken((new EmailConfirmation($this->getModule('db')))->issue($newUser->getId()))
                ->setToUSer($user)
                ->send();
        } catch (\Core\Exception\Runtime $e) {
            trigger_error(__METHOD__ . ' [' . $e->getCode() . ']: ' . $e->getMessage(), E_USER_WARNING);
            if ($e->getMessage() !== 'Message could not be sent') {
                throw $e;
            }
        }

        $response->getBody()->write($newUser->toPublicJson());
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * Update the current user
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     *
     * @throws BadRequestException
     * @throws ConflictException
     * @throws NotFoundException
     * @throws RangeException
     * @throws RuntimeException
     * @throws ForbiddenException
     */
    #[OAS\Operation\Put(
        path: '/api/users/current',
        operationId: 'updateProfile',
        summary: 'Update your profile',
        description: 'Your email unchanged',
        tags: ['Profile'],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(ref: '#/components/schemas/Profile')),
        responses: [
            new OAS\Response(response: 200, description: 'Your profile', content: new OAS\MediaType\Json(ref: '#/components/schemas/User')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 409, description: "Sharing refused for your email's domain", content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
        ],
    )]
    public function update_current(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new RuntimeException('\Users\Entity expected, got ' . get_debug_type($resource));
        }

        if ($request->getAttribute('loggedUserId') !== $resource->getId()) {
            throw new ForbiddenException('Cannot update another user');
        }

        $parsedBody = \Core\Request::getParsedObject($request);

        unset($parsedBody['email']);
        $newUser = $this->applyUpdate($resource, $parsedBody);
        //--- Its language changed: the pages' too, from now on (the lang cookie, Core\Middleware\Localization)
        if ($newUser->getLanguage() !== $resource->getLanguage()) {
            $response = Localization::setCookie((string) $newUser->getLanguage())->addToResponse($response);
        }
        $response->getBody()->write($newUser->toPublicJson());
        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }

    /**
     * Patch the current user
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     *
     * @throws BadRequestException
     * @throws NotImplementedException
     * @throws RuntimeException
     */
    #[OAS\Operation\Patch(
        path: '/api/users/current',
        operationId: 'setPreferences',
        summary: 'Set your theme or language',
        description: 'JSON Patch, `replace` on `/theme` (`dark`, `light`, empty: the device\'s) or `/language`. Signed in, kept in your profile; otherwise, in a cookie',
        security: [],
        tags: ['Profile'],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(
            type: 'array',
            items: new OAS\Schema\Items(ref: '#/components/schemas/Patch'),
            example: [['op' => 'replace', 'path' => '/theme', 'value' => 'dark']],
        )),
        responses: [
            new OAS\Response(response: 204, description: 'Set'),
            new OAS\Response(response: 400, description: 'A theme or a language not allowed', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 501, ref: '#/components/responses/NotImplemented'),
        ],
    )]
    public function patch_current(Request $request, Response $response, array $args): Response
    {
        $parsedBody = \Core\Request::getParsedBody($request);
        //--- Signed in: their profile too (a guest route: no resource, only who, Auth\AclMiddleware); a guest: the cookie only
        $userId = $request->getAttribute('loggedUserId');
        $user = is_int($userId) && $userId > 0 ? (new Mapper($this->getModule('db')))->getById($userId) : null;

        /** @var Patch $patch */
        foreach ($parsedBody as $patch) {
            if ($patch->getOp() !== Patch::OP_REPLACE) {
                throw new NotImplementedException('Operation ' . $patch->getOp() . ' is not supported');
            }

            switch ($patch->getPath()) {
                case '/theme':
                    if (!in_array($patch->getValue(), ['', 'dark', 'light'])) {
                        throw new RuntimeException("Theme {$patch->getValue()} is not allowed, empty, dark or light only");
                    }
                    //--- '': System, the device's (Users\Entity: null)
                    $cookie = self::setCookie('theme', $patch->getValue());
                    $response = $cookie->addToResponse($response);
                    if ($user !== null) {
                        //--- Kept in the profile: it follows the user to another browser at sign-in (Auth\Session)
                        (new Mapper($this->getModule('db')))->updateTheme($user->setTheme($patch->getValue()));
                        $response = \Auth\Session::expire(\Auth\Session::THEME_GUEST)->addToResponse($response);
                    } else {
                        //--- A guest's pick, marked: it wins at the sign-in (no flip), unlike a cookie left by a sign-out
                        $response = self::setCookie(\Auth\Session::THEME_GUEST, '1')->addToResponse($response);
                    }
                    break;
                case '/language':
                    //--- The footer's switch: the pages' language (its cookie); signed in, the profile's too (the
                    //--- emails, the next sign-in): one language per user. The app's only, not a vote page's others
                    if (!in_array($patch->getValue(), Entity::LANGUAGES, true)) {
                        throw new RuntimeException("Language {$patch->getValue()} is not allowed: " . implode(', ', Entity::LANGUAGES) . ' only');
                    }
                    $response = Localization::setCookie((string) $patch->getValue())->addToResponse($response);
                    if ($user !== null && $user->getLanguage() !== $patch->getValue()) {
                        (new Mapper($this->getModule('db')))->updateLanguage($user->setLanguage((string) $patch->getValue()));
                    }
                    break;
                default:
                    throw new NotImplementedException('Path ' . $patch->getPath() . ' is not supported');
            }
        }

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * Update a user
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     *
     * @throws BadRequestException
     * @throws ConflictException
     * @throws NotFoundException
     * @throws RangeException
     * @throws RuntimeException
     */
    #[OAS\Operation\Put(
        path: '/api/users/{user_id}',
        operationId: 'updateUser',
        summary: 'Update a user',
        description: 'Their profile, their email, their roles',
        tags: ['Administration'],
        parameters: [new OAS\Parameter(name: 'user_id', in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(schema: new OAS\Schema(allOf: [
            new OAS\Schema(ref: '#/components/schemas/Profile'),
            new OAS\Schema(properties: [
                new OAS\Property(property: 'email', schema: new OAS\Schema(type: 'string', format: 'email')),
                new OAS\Property(property: 'roles', schema: new OAS\Schema(type: 'array', items: new OAS\Schema\Items(type: 'string', enum: \Auth\Acl::ROLES))),
            ]),
        ]))),
        responses: [
            new OAS\Response(response: 200, description: 'The user', content: new OAS\MediaType\Json(ref: '#/components/schemas/User')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 409, ref: '#/components/responses/Conflict'),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
            new OAS\Response(response: 422, description: 'An active account without a role', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function update(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new RuntimeException('\Users\Entity expected, got ' . get_debug_type($resource));
        }

        $user_id = (int) $args['user_id'];
        if ($resource->getId() !== $user_id) {
            throw new NotFoundException('User does not exist');
        }

        $parsedBody = \Core\Request::getParsedObject($request);
        //--- An active account keeps a role: without any, every page would be refused once signed in
        if ((bool) $resource->getIsActive() && count((array) ($parsedBody['roles'] ?? [])) === 0) {
            throw new Unprocessable('An active account keeps at least one role: inactivate it first');
        }
        $newUser = $this->applyUpdate($resource, $parsedBody);

        try {
            $roles = new \Roles\Entities();
            foreach ((array) ($parsedBody['roles'] ?? []) as $role) {
                $roles->addEntity(new \Roles\Entity(['user_id' => $newUser->getUserId(), 'role' => $role]));
            }
            $mapper = new \Roles\Mapper($this->getModule('db'));
            $newRoles = $mapper->update($user_id, $roles);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new ConflictException('Error updating the roles');
            }

            throw $e;
        }

        $response->getBody()->write($newUser->toPublicJson());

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
     * @throws BadRequestException
     * @throws NotFoundException
     * @throws NotImplementedException
     * @throws RangeException
     * @throws RuntimeException
     * @throws DevException
     */
    #[OAS\Operation\Patch(
        path: '/api/users/{user_id}',
        operationId: 'activateUser',
        summary: 'Activate a user, or confirm their account',
        description: 'JSON Patch, `replace` on `/is_active` (1 or 0) or `/confirmed` (an account active at once, confirmed: its limits lifted)',
        tags: ['Administration'],
        parameters: [new OAS\Parameter(name: 'user_id', in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(
            type: 'array',
            items: new OAS\Schema\Items(ref: '#/components/schemas/Patch'),
            example: [['op' => 'replace', 'path' => '/is_active', 'value' => 1]],
        )),
        responses: [
            new OAS\Response(response: 200, description: 'The user', content: new OAS\MediaType\Json(ref: '#/components/schemas/User')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
            new OAS\Response(response: 422, description: 'Your own account, its email not validated, or without a role', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 501, ref: '#/components/responses/NotImplemented'),
        ],
    )]
    public function patch(Request $request, Response $response, array $args): Response
    {
        $user_id = (int) $args['user_id'];

        $parsedBody = \Core\Request::getParsedBody($request);

        $this->getModule('logger')->info("UPDATE user #$user_id");

        try {
            $mapper = new Mapper($this->getModule('db'));
            $user = $mapper->getById($user_id);
        } catch (NotFoundException $e) {
            $this->getModule('logger')->error("PATCH user #$user_id does not exist");
            throw new NotFoundException('User does not exist');
        }

        $this->getModule('logger')->info("PATCH user #{$user->getUserId()}");

        /** @var Patch $patch */
        foreach ($parsedBody as $patch) {
            if ($patch->getOp() !== Patch::OP_REPLACE) {
                throw new NotImplementedException('Operation ' . $patch->getOp() . ' is not supported');
            }

            //--- An auto-activated account confirmed: its quota lifted (Users\Activation, Users\Limits)
            if ($patch->getPath() === '/confirmed') {
                if ($patch->getValue() && (new Activation($this->getModule('db')))->confirm($user)) {
                    $this->getModule('logger')->info("User #{$user->getId()} confirmed");
                    $user = $mapper->getById($user->getId());
                }
                continue;
            }

            try {
                $user->set($patch->getPath(), $patch->getValue());
            } catch (NotImplementedException $e) {
                throw new NotImplementedException('Path ' . $patch->getPath() . ' is not supported');
            }

            if ($patch->getPath() === '/is_active') {
                if (!$patch->getValue() && $user->getId() === (int) $request->getAttribute('loggedUserId')) {
                    throw new Unprocessable('You cannot deactivate your own account');
                }
                //--- Its email validated first (the database's `is_active_CHECK`), then a role: without any, every page
                //--- would be refused once signed in
                if ($patch->getValue() && $user->getIsEmailValidated() === 0) {
                    throw new Unprocessable('The account\'s email is not validated: it can\'t be activated');
                }
                if ($patch->getValue() && count((new \Roles\Mapper($this->getModule('db')))->getByUserId($user->getId())) === 0) {
                    throw new Unprocessable('The account has no role: give it one before activating it');
                }

                $mapper->setIsActive($user, (bool) $patch->getValue());

                if (!$patch->getValue()) {
                    //--- Its web session ends on its next request (Auth\AclMiddleware); its tokens are revoked for good
                    $revoked = (new \ApiTokens\Mapper($this->getModule('db')))->revokeAllByUserId($user->getId());
                    $this->getModule('logger')->info("User #{$user->getId()} deactivated: $revoked tokens and consents revoked");
                }

                if ((bool) $patch->getValue()) {
                    try {
                        //--- Send activated email
                        $message = new ActivatedAccount($request, ActivatedAccount::TRANSPORT_EMAIL);
                        $message
                            ->setToUSer($user)
                            ->send();
                    } catch (\Core\Exception\Runtime $e) {
                        trigger_error(__METHOD__ . ' [' . $e->getCode() . '] /error/: ' . $e->getMessage(), E_USER_WARNING);
                        if ($e->getMessage() !== 'Message could not be sent') {
                            throw $e;
                        }
                    }
                }
            }
        }

        $mapper->update($user);
        $response->getBody()->write($user->toPublicJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_OK);
    }

    /**
     * Delete a User
     *
     * @param Request $request
     * @param Response $response
     *
     * @param array $args
     *
     * @return Response
     *
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws RuntimeException
     * @throws RangeException
     * @throws Unprocessable
     */
    #[OAS\Operation\Delete(
        path: '/api/users/{user_id}',
        operationId: 'deleteUser',
        summary: 'Delete a user',
        description: 'An inactive one only',
        tags: ['Administration'],
        parameters: [new OAS\Parameter(name: 'user_id', in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 204, description: 'Deleted'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 422, description: 'The account is active', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function delete(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new RuntimeException('\Users\Entity expected, got ' . get_debug_type($resource));
        }

        if ($resource->getIsActive()) {
            $this->getModule('logger')->error("DELETE user#" . $resource->getUserId() . ': cannot delete an active user');
            throw new Unprocessable('User is active: cannot be deleted');
        }

        //--- Same rules as the user deleting their own account
        $counts = (new Deletion($this->getModule('db')))->delete($resource);
        $this->getModule('logger')->info("DELETE user#" . $resource->getUserId() . ' by an admin: ' . json_encode($counts));
        $this->notifyDeleted($request, $resource);

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * Delete the logged in user's own account (My Profile)
     *
     * The body confirms it: `{"email": "<the account's email>"}`. Then signed out ({@see Deletion} for what's deleted).
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws ForbiddenException
     * @throws RuntimeException
     * @throws Unprocessable The email doesn't match
     */
    #[OAS\Operation\Delete(
        path: '/api/users/current',
        operationId: 'deleteAccount',
        summary: 'Delete your account',
        description: 'Confirmed by its email; then signed out',
        tags: ['Profile'],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(
            required: ['email'],
            properties: [new OAS\Property(property: 'email', schema: new OAS\Schema(type: 'string', format: 'email', description: "Your account's"))],
        )),
        responses: [
            new OAS\Response(response: 204, description: 'Deleted, signed out'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 422, description: "Not your account's email", content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function delete_current(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new RuntimeException('\Users\Entity expected, got ' . get_debug_type($resource));
        }
        if ($request->getAttribute('loggedUserId') !== $resource->getId()) {
            throw new ForbiddenException('Cannot delete another user');
        }

        $body = json_decode((string) $request->getBody(), true);
        $email = is_array($body) && is_string($body['email'] ?? null) ? trim($body['email']) : '';
        if ($email === '' || mb_strtolower($email) !== mb_strtolower($resource->getEmail())) {
            throw new Unprocessable('Type the email of your account to confirm');
        }

        $counts = (new Deletion($this->getModule('db')))->delete($resource);
        $this->getModule('logger')->info("DELETE user#" . $resource->getUserId() . ' by themselves: ' . json_encode($counts));
        $this->notifyDeleted($request, $resource);

        //--- Signed out
        return $this->logout($request, $response, $args)->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * Tell the user their account was deleted, at the address it had
     *
     * @param Request $request
     * @param Entity $user The deleted user
     */
    private function notifyDeleted(Request $request, Entity $user): void
    {
        try {
            (new \Core\Message\AccountDeleted($request, \Core\Message\AccountDeleted::TRANSPORT_EMAIL))
                ->setToUSer($user)
                ->send();
        } catch (\Core\Exception\Runtime $e) {
            trigger_error(__METHOD__ . "(user #{$user->getId()}): " . $e->getMessage(), E_USER_WARNING);
        }
    }

    /**
     * Update a user
     *
     * @param $resource
     * @param $userData
     * @return Entity
     * @throws ConflictException
     * @throws NotFoundException
     * @throws RangeException
     * @throws RuntimeException
     */
    private function applyUpdate(Entity $resource, array $userData): Entity
    {
        $user = $resource->fromArray($userData);
        try {
            $mapper = new Mapper($this->getModule('db'));
            $newUser = $mapper->update($user);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new ConflictException('User already exist');
            }

            throw $e;
        }
        return $user;
    }

    /**
     * A new password, from a request's fields: the policy's rules followed (PasswordPolicy)
     *
     * @param array       $fields
     * @param string|null $email The account's, not in the password
     * @return string
     *
     * @throws BadRequestException Missing, not a text, or a rule broken (named in the message)
     */
    private static function validPassword(#[\SensitiveParameter] array $fields, ?string $email = null): string
    {
        return PasswordPolicy::check($fields['password'] ?? null, $email);
    }

    /**
     * Set the $name cookie to $value
     *
     * @param string $name
     * @param string $value
     * @param int    $extra_expiration
     * @return SetCookie
     * @throws RuntimeException
     */
    protected static function setCookie(string $name, string $value, int $extra_expiration = 0): SetCookie
    {
        try {
            $cookie = new SetCookie(
                $name,
                $value,
                time() + Settings::getInstance()->jwt->expiration + $extra_expiration,
                '/',
                '',
                Env::isProd(),
                true,
                'strict'
            );
        } catch (InvalidArgumentException $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
            throw new RuntimeException("Cannot set the $name cookie");
        }
        return $cookie;
    }

}