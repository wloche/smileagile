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
    public const RATE_LIMIT_PER_MINUTE = 120;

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
            $response = (new \Slim\Psr7\Factory\ResponseFactory())->createResponse(429);
            $response->getBody()->write(json_encode(['error' => 'Too many requests, retry in a minute']));

            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withHeader('Retry-After', '60');
        }

        return $handler->handle(
            $request
                ->withAttribute('token', ['user-id' => $apiToken->getUserId(), 'scope' => $apiToken->getScope()])
                ->withAttribute(self::ATTRIBUTE, $apiToken)
        );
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
