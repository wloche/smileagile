<?php
/**
 * Class ApiController
 *
 * @package SocialLogin
 */
declare(strict_types=1);

namespace SocialLogin;

use Core\Exception\NotFound as NotFoundException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class ApiController
 *
 * The logged in user's connected accounts (social login):
 * - `DELETE /api/users/current/identities/{provider}`: unlink, unless it's the last way to sign in
 *
 * Sign in, sign up, link: {@see ViewsController}.
 *
 * @package SocialLogin
 */
class ApiController extends \Core\Controller\Api
{

    /**
     * DELETE /api/users/current/identities/{provider}: unlink a provider from the logged in user
     *
     * Refused when it's the last way to sign in: no password, no other provider.
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws NotFoundException
     * @throws \Core\Exception\Conflict
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    public function unlink(Request $request, Response $response, array $args): Response
    {
        $userId = (int) $request->getAttribute('loggedUserId');
        $db = $this->getModule('db');
        $mapper = new Mapper($db);

        $identities = $mapper->getByUserId($userId);
        if (!isset($identities[$args['provider']])) {
            throw new NotFoundException('This provider is not linked');
        }

        $user = (new \Users\Mapper($db))->getById($userId);
        if (!$user->hasPassword() && count($identities) === 1) {
            throw new \Core\Exception\Conflict('The last way to sign in: set a password first (Forgotten password)');
        }

        $mapper->delete($userId, $args['provider']);
        $this->getModule('logger')->info("User #$userId unlinked {$args['provider']}");

        return $response->withStatus(204);
    }

}
