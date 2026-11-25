<?php
/**
 * Class ApiController
 *
 * @package ApiTokens
 */

declare(strict_types=1);

namespace ApiTokens;

use Core\Exception\BadRequest;
use Core\Exception\NotFound;
use Core\Exception\Range;
use Core\Exception\Runtime;
use Core\Exception\Unprocessable;
use Fig\Http\Message\StatusCodeInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class ApiController
 *
 * Personal access tokens of the logged in user, for the MCP server.
 *
 * @package ApiTokens
 */
class ApiController extends \Core\Controller\Api
{

    /** Maximum number of active tokens per user */
    public const int MAX_ACTIVE_TOKENS = 10;

    /**
     * GET /api/users/current/tokens: the tokens of the logged in user (never their value nor hash)
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Range
     */
    public function getAll(Request $request, Response $response, array $args): Response
    {
        $mapper = new Mapper($this->getModule('db'));
        $tokens = array_map(
            static fn (Entity $token): array => $token->toArray(),
            $mapper->getByUserId($this->getUserId($request))
        );

        $response->getBody()->write(json_encode($tokens));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * POST /api/users/current/tokens: create a token. Its value is in the response, and only there.
     *
     * Body: `name` (mandatory), `scope` (`read` by default, or `write`), `expires_in_days` (90 by default, 1 to 365)
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws BadRequest
     * @throws Range
     * @throws Runtime
     * @throws Unprocessable Too many active tokens
     * @throws \Random\RandomException
     */
    public function create(Request $request, Response $response, array $args): Response
    {
        $body = \Core\Request::getParsedBody($request);
        if (!is_array($body)) {
            throw new BadRequest('JSON object expected');
        }

        //--- A text: a list or an object refused (it read "Array")
        $name = is_scalar($body['name'] ?? null) ? trim((string) $body['name']) : '';
        if ($name === '' || mb_strlen($name) > Entity::MAX_NAME_LENGTH) {
            throw new BadRequest('"name" is mandatory, ' . Entity::MAX_NAME_LENGTH . ' characters maximum');
        }

        $scope = $body['scope'] ?? Entity::SCOPE_READ;
        if (!in_array($scope, Entity::SCOPES, true)) {
            throw new BadRequest('"scope" must be one of: ' . implode(', ', Entity::SCOPES));
        }

        $days = $body['expires_in_days'] ?? Entity::DEFAULT_EXPIRATION_DAYS;
        if (!is_int($days) || $days < 1 || $days > Entity::MAX_EXPIRATION_DAYS) {
            throw new BadRequest('"expires_in_days" must be an integer from 1 to ' . Entity::MAX_EXPIRATION_DAYS);
        }

        $userId = $this->getUserId($request);
        $mapper = new Mapper($this->getModule('db'));
        if ($mapper->countActiveByUserId($userId) >= self::MAX_ACTIVE_TOKENS) {
            throw new Unprocessable('Too many active tokens: ' . self::MAX_ACTIVE_TOKENS . ' maximum, revoke one first');
        }

        $created = $mapper->create($userId, $name, $scope, $days);

        //--- The only time the token value is sent
        $response->getBody()->write(json_encode(
            $created['entity']->toArray() + ['token' => $created['token']]
        ));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('Cache-Control', 'no-store')
            ->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * POST /api/users/current/tokens/{id}/renew: a token of the logged in user renewed (expiring, or expired): a new one,
     * its name and access, the default expiration, its value in the response only; the old one revoked (one
     * transaction: Mapper::renew())
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws NotFound Unknown, or another user's
     * @throws Unprocessable An OAuth connection (reconnected from its AI assistant), revoked, or the limit reached
     * @throws Range
     * @throws Runtime
     * @throws \Random\RandomException
     */
    public function renew(Request $request, Response $response, array $args): Response
    {
        $mapper = new Mapper($this->getModule('db'));
        $token = $mapper->getByIdForUser((int) $args['id'], $this->getUserId($request));
        if ($token->getOAuthClientId() !== null) {
            throw new Unprocessable('An AI assistant\'s connection (OAuth): reconnect it from the assistant');
        }
        if ($token->getStatus() === Entity::STATUS_REVOKED) {
            throw new Unprocessable('Token revoked: create a new one');
        }

        $renewed = $mapper->renew($token, self::MAX_ACTIVE_TOKENS);

        //--- As a creation: the only time the new token's value is sent
        $response->getBody()->write(json_encode(
            $renewed['entity']->toArray() + ['token' => $renewed['token']]
        ));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('Cache-Control', 'no-store')
            ->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * DELETE /api/users/current/tokens/{id}: revoke a token of the logged in user
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws NotFound Unknown, already revoked, or belongs to another user
     */
    public function revoke(Request $request, Response $response, array $args): Response
    {
        $mapper = new Mapper($this->getModule('db'));
        $mapper->revoke((int) $args['id'], $this->getUserId($request));

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * The logged in user, set by Auth\AclMiddleware from the verified JWT
     *
     * @param Request $request
     *
     * @return int
     */
    private function getUserId(Request $request): int
    {
        return (int) $request->getAttribute('loggedUserId');
    }

}
