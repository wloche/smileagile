<?php
/**
 * Class McpAccessTokenMiddleware
 *
 * @package Auth
 */

declare(strict_types=1);

namespace Auth;

use ApiTokens\Entity as ApiToken;
use ApiTokens\Mapper as ApiTokensMapper;
use JimTools\JwtAuth\Exceptions\AuthorizationException;
use Mcp\Schema\JsonRpc\Error as JsonRpcError;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Routing\RouteContext;

/**
 * Class McpAccessTokenMiddleware
 *
 * Authenticates the MCP server's routes (permission `mcp.canUse`) with a personal access token (#921),
 * `Authorization: Bearer sa_…`, or an OAuth access token (#926) issued for a consent, which is an `api_token` row too.
 * Neither the login JWT nor the `token` cookie are accepted there.
 *
 * Checked on every request: the token exists, isn't revoked, isn't expired. Then, as the JWT middleware does, the
 * request gets the `token` attribute (`user-id`), so {@see AclMiddleware} applies the same ACL.
 *
 * @package Auth
 */
final class McpAccessTokenMiddleware implements MiddlewareInterface
{

    /** @var string Permission of the routes authenticated by a personal access token */
    public const PERMISSION = 'mcp.canUse';

    /** @var string Request attribute: the {@see ApiToken} used (scope…), also tells the JWT middleware to step aside */
    public const ATTRIBUTE = 'apiToken';

    /** @var int Requests per token and per minute */
    public const RATE_LIMIT_PER_MINUTE = 60;

    /** @var ContainerInterface */
    private $container;

    /**
     * @param ContainerInterface $container
     */
    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
    }

    /**
     * @inheritDoc
     *
     * @throws AuthorizationException No token, unknown, revoked or expired: 401
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $route = RouteContext::fromRequest($request)->getRoute();
        if ($route === null || $route->getArgument('permission') !== self::PERMISSION) {
            return $handler->handle($request);
        }

        $header = $request->getHeaderLine('Authorization');
        $mapper = new ApiTokensMapper($this->container->get('db'));

        if (preg_match('/^Bearer\s+(' . preg_quote(ApiToken::PREFIX, '/') . '[A-Za-z0-9_-]+)$/', $header, $matches)) {
            $apiToken = $mapper->getActiveByToken($matches[1]);
            if ($apiToken === null) {
                throw new AuthorizationException('Unknown, revoked or expired personal access token');
            }
        } elseif (preg_match('/^Bearer\s+[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/', $header)) {
            $apiToken = $this->oauthConsent($request, $mapper);
        } else {
            throw new AuthorizationException('A personal access token or an OAuth access token is required');
        }

        if ($mapper->recordUse($apiToken->getId()) > self::RATE_LIMIT_PER_MINUTE) {
            return self::tooManyRequests($request, $mapper->getRateWindowSecondsLeft($apiToken->getId()));
        }

        return $handler->handle(
            $request
                ->withAttribute('token', ['user-id' => $apiToken->getUserId(), 'scope' => $apiToken->getScope()])
                ->withAttribute(self::ATTRIBUTE, $apiToken)
        );
    }

    /**
     * Over the rate limit: what happened and when to retry, as a JSON-RPC error. A JSON-RPC request gets it for its id,
     * as any other error (HTTP 200): the AI client hands it to the assistant, where a 429 may only fail the transport;
     * anything else (a notification, GET, DELETE) gets a 429
     *
     * @param ServerRequestInterface $request
     * @param int $retryAfter Seconds
     *
     * @return ResponseInterface
     */
    private static function tooManyRequests(ServerRequestInterface $request, int $retryAfter): ResponseInterface
    {
        $text = sprintf(
            'Rate limit reached: %d requests a minute per access (a personal access token or an OAuth connection). Retry in %d seconds.',
            self::RATE_LIMIT_PER_MINUTE,
            $retryAfter
        );

        //--- The requests of the body (a batch: each of them), a notification and a response have no id to answer
        $body = json_decode((string) $request->getBody(), true);
        $batch = is_array($body) && array_is_list($body);
        $messages = $batch ? $body : [$body];
        $errors = [];
        foreach ($messages as $message) {
            if (is_array($message) && isset($message['method']) && (is_string($message['id'] ?? null) || is_int($message['id'] ?? null))) {
                $errors[] = new JsonRpcError($message['id'], JsonRpcError::SERVER_ERROR, $text, ['retry_after' => $retryAfter]);
            }
        }

        $response = (new \Slim\Psr7\Factory\ResponseFactory())->createResponse($errors ? 200 : 429);
        $response->getBody()->write(json_encode(match (true) {
            $errors === [] => new JsonRpcError(null, JsonRpcError::SERVER_ERROR, $text, ['retry_after' => $retryAfter]),
            $batch => $errors,
            default => $errors[0],
        }));

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('Retry-After', (string) $retryAfter);
    }

    /**
     * The consent of an OAuth access token (#926): signed with the OAuth key, not expired nor revoked, and its consent
     * (`api_token`, for this client) still active
     *
     * @param ServerRequestInterface $request
     * @param ApiTokensMapper $mapper
     *
     * @return ApiToken
     *
     * @throws AuthorizationException
     */
    private function oauthConsent(ServerRequestInterface $request, ApiTokensMapper $mapper): ApiToken
    {
        try {
            $validated = \OAuth\Server::resource($this->container->get('db'))->validateAuthenticatedRequest($request);
        } catch (\League\OAuth2\Server\Exception\OAuthServerException $e) {
            throw new AuthorizationException('Invalid, revoked or expired OAuth access token');
        }

        $consent = $mapper->getActiveConsent(
            (int) $validated->getAttribute('oauth_user_id'),
            (string) $validated->getAttribute('oauth_client_id')
        );
        if ($consent === null) {
            throw new AuthorizationException('Revoked or expired OAuth consent');
        }

        return $consent;
    }

}
