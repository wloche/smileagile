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


use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

use Lcobucci\JWT\Builder;
use Lcobucci\JWT\Signer\Key;
use Lcobucci\JWT\Signer\Hmac\Sha256;

use Core\Env;
use Core\Settings;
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
     * @throws NotFound
     * @throws \Core\Exception\BadRequest
     * @throws \Core\Exception\Env
     * @throws \Core\Exception\Runtime
     */
    public function auth(Request $request, Response $response, array $args): Response
    {
        //---- Check the user credentials
        $this->getModule('logger')->addInfo(__CLASS__ . '::' . __METHOD__);
        $parsedBody = \Core\Request::getParsedBody($request);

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

        //--- Generate the JWT
        $jwt = (new Jwt($request))
            ->withUser($user)
            ->withDb($this->getModule('db'));

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('Authorization', (string) $jwt)
            ->withStatus(201);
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
     * @throws \Core\Exception\BadRequest
     * @throws \Core\Exception\Env
     * @throws \Core\Exception\Runtime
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

}