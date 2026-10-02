<?php
/**
 * Class Controller
 *
 * @package OAuth
 */

namespace OAuth;

use ApiTokens\Entity as ApiToken;
use Auth\Acl;
use Core\Env;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\RequestTypes\AuthorizationRequestInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteContext;

/**
 * Class Controller
 *
 * OAuth 2.1 for the web connectors (#926), per the MCP authorization specification:
 * - discovery: protected resource metadata (RFC 9728) and authorization server metadata (RFC 8414)
 * - dynamic client registration (RFC 7591): public clients, https or loopback redirect URIs, rate limited per IP
 * - authorization: login, then a consent page; authorization code with PKCE (S256 only)
 * - token: the authorization code or a refresh token (rotated)
 *
 * A consent is an `api_token` row (the user, the chosen scope, the revocation in My Profile): the codes and tokens
 * issued for it carry its ID, and the MCP middleware loads it on every request.
 *
 * All the routes are public: the authorization endpoint reads the login cookie itself.
 *
 * @package OAuth
 */
class Controller extends \Core\Controller
{

    /** @var int Clients registered per IP and per hour */
    public const MAX_REGISTRATIONS_PER_HOUR = 20;
    /** @var int Redirect URIs per client */
    public const MAX_REDIRECT_URIS = 5;
    /** @var int Length of a client name (`api_token.name`) */
    public const MAX_NAME_LENGTH = 100;
    /** @var int Seconds to answer the consent page */
    public const CONSENT_TTL = 600;
    /** @var string Query parameter of the reload by the site itself, so that the SameSite=strict login cookie is sent */
    public const BOUNCE = '_bounce';

    /**
     * GET /.well-known/oauth-protected-resource[/mcp]: the protected resource metadata (RFC 9728)
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function protectedResource(Request $request, Response $response, array $args): Response
    {
        $base = self::baseUrl($request);

        return self::json($response, [
            'resource'                 => $base . '/mcp',
            'authorization_servers'    => [$base],
            'scopes_supported'         => ApiToken::SCOPES,
            'bearer_methods_supported' => ['header'],
            'resource_name'            => 'SmileAgile',
        ]);
    }

    /**
     * GET /.well-known/oauth-authorization-server: the authorization server metadata (RFC 8414)
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function authorizationServer(Request $request, Response $response, array $args): Response
    {
        $base = self::baseUrl($request);

        return self::json($response, [
            'issuer'                                => $base,
            'authorization_endpoint'                => $base . '/oauth/authorize',
            'token_endpoint'                        => $base . '/oauth/token',
            'registration_endpoint'                 => $base . '/oauth/register',
            'scopes_supported'                      => ApiToken::SCOPES,
            'response_types_supported'              => ['code'],
            'response_modes_supported'              => ['query'],
            'grant_types_supported'                 => ['authorization_code', 'refresh_token'],
            'token_endpoint_auth_methods_supported' => ['none'],
            'code_challenge_methods_supported'      => ['S256'],
        ]);
    }

    /**
     * POST /oauth/register: dynamic client registration (RFC 7591), public clients only
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws \Random\RandomException
     */
    public function register(Request $request, Response $response, array $args): Response
    {
        $body = json_decode((string) $request->getBody(), true);
        if (!is_array($body)) {
            return self::registrationError($response, 'invalid_client_metadata', 'A JSON object is expected');
        }

        //--- Redirect URIs: https, or http on the loopback (RFC 8252); exact, no fragment
        $uris = $body['redirect_uris'] ?? null;
        if (!is_array($uris) || !$uris || count($uris) > self::MAX_REDIRECT_URIS) {
            return self::registrationError($response, 'invalid_redirect_uri', '"redirect_uris": 1 to ' . self::MAX_REDIRECT_URIS . ' URIs');
        }
        foreach ($uris as $uri) {
            if (!is_string($uri) || !self::isValidRedirectUri($uri)) {
                return self::registrationError($response, 'invalid_redirect_uri', 'Redirect URIs must be https, or http on localhost, without a fragment');
            }
        }

        //--- Public clients: no secret
        $authMethod = $body['token_endpoint_auth_method'] ?? 'none';
        if ($authMethod !== 'none') {
            return self::registrationError($response, 'invalid_client_metadata', 'Only public clients: "token_endpoint_auth_method" must be "none"');
        }
        $grantTypes = $body['grant_types'] ?? ['authorization_code', 'refresh_token'];
        if (!is_array($grantTypes) || array_diff($grantTypes, ['authorization_code', 'refresh_token'])) {
            return self::registrationError($response, 'invalid_client_metadata', '"grant_types": authorization_code and refresh_token only');
        }
        $responseTypes = $body['response_types'] ?? ['code'];
        if (!is_array($responseTypes) || array_diff($responseTypes, ['code'])) {
            return self::registrationError($response, 'invalid_client_metadata', '"response_types": code only');
        }

        $name = is_string($body['client_name'] ?? null) ? trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $body['client_name'])) : '';
        $name = mb_substr($name !== '' ? $name : 'MCP client', 0, self::MAX_NAME_LENGTH);

        $ip = self::clientIp($request);
        $clients = new Repositories\ClientRepository($this->getModule('db'));
        if ($clients->countRecentByIp($ip) >= self::MAX_REGISTRATIONS_PER_HOUR) {
            return self::json($response, ['error' => 'too_many_requests', 'error_description' => 'Too many registrations, retry later'], 429)
                ->withHeader('Retry-After', '3600');
        }

        $clientId = $clients->create($name, $uris, $ip);

        return self::json($response, [
            'client_id'                  => $clientId,
            'client_id_issued_at'        => time(),
            'client_name'                => $name,
            'redirect_uris'              => array_values($uris),
            'grant_types'                => ['authorization_code', 'refresh_token'],
            'response_types'             => ['code'],
            'token_endpoint_auth_method' => 'none',
        ], 201);
    }

    /**
     * GET /oauth/authorize: the consent page, once logged in; POST: the user's answer
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws \Core\Exception\Env
     */
    public function authorize(Request $request, Response $response, array $args): Response
    {
        $db = $this->getModule('db');
        $server = Server::authorization($db);
        $request = self::withKnownScopes($request);
        $query = self::canonicalQuery($request);

        try {
            $authRequest = $server->validateAuthorizationRequest($request);
        } catch (OAuthServerException $e) {
            //--- Unknown client or redirect URI: never redirected (an error page), else back to the client
            return $e->generateHttpResponse($response);
        }

        if ($authRequest->getCodeChallengeMethod() !== 'S256') {
            return self::errorRedirect($response, $authRequest, 'invalid_request', 'PKCE with S256 is required');
        }
        $resource = $request->getQueryParams()['resource'] ?? null;
        if ($resource !== null && !self::isThisResource($request, $resource)) {
            return self::errorRedirect($response, $authRequest, 'invalid_target', 'The resource must be ' . self::baseUrl($request) . '/mcp');
        }

        //--- Logged in? The SameSite=strict cookie isn't sent when coming from the client's site: reload from here once
        $userId = self::loggedUserId($request);
        if ($userId === null) {
            if (!array_key_exists(self::BOUNCE, $request->getQueryParams())) {
                return self::bounce($response, '/oauth/authorize?' . $query . '&' . self::BOUNCE . '=1');
            }
            $login = RouteContext::fromRequest($request)->getRouteParser()
                ->urlFor('users.login', [], ['back_uri' => '/oauth/authorize?' . $query]);

            return $response->withHeader('Location', $login)->withStatus(302);
        }

        $client = $authRequest->getClient();
        $writeRequested = in_array(ApiToken::SCOPE_WRITE, array_map(static fn ($scope) => $scope->getIdentifier(), $authRequest->getScopes()), true);
        $allowed = $this->canAuthorize($userId);

        if ($request->getMethod() === 'POST') {
            $body = (array) $request->getParsedBody();
            if (!self::isValidConsent($userId, $query, (string) ($body['consent_token'] ?? ''), (string) ($body['consent_time'] ?? ''))) {
                return self::json($response, ['error' => 'invalid_request', 'error_description' => 'The consent page expired, start again from the AI assistant'], 400);
            }
            if (!$allowed || ($body['decision'] ?? '') !== 'allow') {
                return self::errorRedirect($response, $authRequest, 'access_denied', 'The user denied the access');
            }

            $scope = ($writeRequested && ($body['allow_write'] ?? '') === '1') ? ApiToken::SCOPE_WRITE : ApiToken::SCOPE_READ;
            $consentId = (new \ApiTokens\Mapper($db))->consent($userId, $client->getIdentifier(), $client->getName(), $scope);

            $authRequest->setUser(new Entities\User($consentId));
            $authRequest->setAuthorizationApproved(true);

            return $server->completeAuthorizationRequest($authRequest, $response);
        }

        $time = (string) time();
        $this->getModule('view')->render($response->withStatus($allowed ? 200 : 403), 'oauth.consent.html', [
            'page_title'      => _('Connect an AI assistant'),
            'allowed'         => $allowed,
            'client_name'     => $client->getName(),
            'redirect_host'   => (string) parse_url(self::redirectUri($authRequest), PHP_URL_HOST),
            'write_requested' => $writeRequested,
            'expiration_days' => \ApiTokens\Mapper::OAUTH_EXPIRATION_DAYS,
            'action'          => '/oauth/authorize?' . $query,
            'consent_token'   => self::consentToken($userId, $time, $query),
            'consent_time'    => $time,
        ]);

        return $response->withHeader('Cache-Control', 'no-store')->withHeader('X-Frame-Options', 'DENY');
    }

    /**
     * POST /oauth/token: an authorization code (with its PKCE verifier) or a refresh token for tokens
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws \Core\Exception\Env
     */
    public function token(Request $request, Response $response, array $args): Response
    {
        $resource = ((array) $request->getParsedBody())['resource'] ?? null;
        if ($resource !== null && !self::isThisResource($request, $resource)) {
            return self::cors(self::json($response, ['error' => 'invalid_target', 'error_description' => 'The resource must be ' . self::baseUrl($request) . '/mcp'], 400));
        }

        try {
            $response = Server::authorization($this->getModule('db'))->respondToAccessTokenRequest($request, $response);
        } catch (OAuthServerException $e) {
            $response = $e->generateHttpResponse($response);
        }

        return self::cors($response);
    }

    /**
     * OPTIONS: CORS preflight of the discovery, registration and token endpoints (browser-based clients)
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function preflight(Request $request, Response $response, array $args): Response
    {
        return self::cors($response->withStatus(204))
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
            ->withHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, MCP-Protocol-Version')
            ->withHeader('Access-Control-Max-Age', '86400');
    }

    /**
     * Scheme, host and port of the request: the issuer and the resource (X-Forwarded-Proto behind the load balancer)
     *
     * @param Request $request
     *
     * @return string f.e. https://www.smileagile.io
     */
    public static function baseUrl(Request $request): string
    {
        $uri = $request->getUri();
        $scheme = $request->getHeaderLine('X-Forwarded-Proto') ?: $uri->getScheme();

        return $scheme . '://' . $uri->getHost() . ($uri->getPort() ? ':' . $uri->getPort() : '');
    }

    /**
     * Can the user connect an AI assistant: same privilege as /mcp (TEAMS.OWNER or ORGANIZATIONS.OWNER)
     *
     * @param int $userId
     *
     * @return bool
     */
    private function canAuthorize(int $userId): bool
    {
        $acl = new Acl();
        foreach ((new \Roles\Mapper($this->getModule('db')))->getByUserId($userId) as $role) {
            if ($acl->isAllowed($role, null, \Auth\McpAccessTokenMiddleware::PERMISSION)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The logged in user, from the login cookie: signed, not expired, issued here
     *
     * @param Request $request
     *
     * @return int|null
     */
    private static function loggedUserId(Request $request): ?int
    {
        $jwt = (string) ($request->getCookieParams()['token'] ?? '');
        if ($jwt === '') {
            return null;
        }

        try {
            $token = \Auth\Jwt::parse($jwt);
        } catch (\Throwable $e) {
            return null;
        }
        if ($token->isExpired(new \DateTimeImmutable()) || !$token->hasBeenIssuedBy($request->getUri()->getHost())) {
            return null;
        }

        $userId = $token->claims()->get('user-id');

        return is_numeric($userId) ? (int) $userId : null;
    }

    /**
     * The scopes the server knows (read, write): the others are ignored rather than refused, f.e. offline_access
     *
     * @param Request $request
     *
     * @return Request
     */
    private static function withKnownScopes(Request $request): Request
    {
        $params = $request->getQueryParams();
        if (!isset($params['scope']) || !is_string($params['scope'])) {
            return $request;
        }

        $scopes = array_intersect(preg_split('/\s+/', trim($params['scope'])), ApiToken::SCOPES);
        if ($scopes) {
            $params['scope'] = implode(' ', $scopes);
        } else {
            unset($params['scope']);
        }

        return $request->withQueryParams($params);
    }

    /**
     * The authorization request's parameters, sorted, without the bounce: signed by the consent page
     *
     * @param Request $request
     *
     * @return string
     */
    private static function canonicalQuery(Request $request): string
    {
        $params = $request->getQueryParams();
        unset($params[self::BOUNCE]);
        ksort($params);

        return http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * The consent page's token: binds the answer to the user, the request and the time (CSRF), on top of the
     * SameSite=strict login cookie
     *
     * @param int $userId
     * @param string $time
     * @param string $query
     *
     * @return string
     *
     * @throws \Core\Exception\Env
     */
    private static function consentToken(int $userId, string $time, string $query): string
    {
        return hash_hmac('sha256', "oauth-consent|$userId|$time|$query", Env::getJwtSecret());
    }

    /**
     * @param int $userId
     * @param string $query
     * @param string $token
     * @param string $time
     *
     * @return bool
     *
     * @throws \Core\Exception\Env
     */
    private static function isValidConsent(int $userId, string $query, string $token, string $time): bool
    {
        return ctype_digit($time)
            && abs(time() - (int) $time) <= self::CONSENT_TTL
            && hash_equals(self::consentToken($userId, $time, $query), $token);
    }

    /**
     * Is the requested resource (RFC 8707) this server's /mcp?
     *
     * @param Request $request
     * @param mixed $resource
     *
     * @return bool
     */
    private static function isThisResource(Request $request, $resource): bool
    {
        return is_string($resource) && rtrim($resource, '/') === self::baseUrl($request) . '/mcp';
    }

    /**
     * A redirect URI a client can register: https, or http on the loopback; no fragment
     *
     * @param string $uri
     *
     * @return bool
     */
    private static function isValidRedirectUri(string $uri): bool
    {
        $parts = parse_url($uri);
        if ($parts === false || strlen($uri) > 2000 || isset($parts['fragment']) || empty($parts['host'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme'] ?? '');

        return $scheme === 'https'
            || ($scheme === 'http' && in_array(strtolower($parts['host']), ['localhost', '127.0.0.1', '[::1]'], true));
    }

    /**
     * Back to the client with an error (RFC 6749, 4.1.2.1), and its state
     *
     * @param Response $response
     * @param AuthorizationRequestInterface $authRequest
     * @param string $error
     * @param string $description
     *
     * @return Response
     */
    private static function errorRedirect(Response $response, AuthorizationRequestInterface $authRequest, string $error, string $description): Response
    {
        $redirectUri = self::redirectUri($authRequest);
        $params = ['error' => $error, 'error_description' => $description];
        if ($authRequest->getState() !== null) {
            $params['state'] = $authRequest->getState();
        }

        return $response
            ->withHeader('Location', $redirectUri . (str_contains($redirectUri, '?') ? '&' : '?') . http_build_query($params))
            ->withStatus(302);
    }

    /**
     * The redirect URI of the request, or the client's only one (validated by league)
     *
     * @param AuthorizationRequestInterface $authRequest
     *
     * @return string
     */
    private static function redirectUri(AuthorizationRequestInterface $authRequest): string
    {
        $registered = (array) $authRequest->getClient()->getRedirectUri();

        return (string) ($authRequest->getRedirectUri() ?? $registered[0] ?? '');
    }

    /**
     * A page reloading the URL from this site, so that the browser sends the SameSite=strict cookie
     *
     * @param Response $response
     * @param string $url
     *
     * @return Response
     */
    private static function bounce(Response $response, string $url): Response
    {
        $url = htmlspecialchars($url, ENT_QUOTES);
        $response->getBody()->write(
            '<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="refresh" content="0;url=' . $url . '">'
            . '<title>SmileAgile</title></head><body><a href="' . $url . '">Continue</a></body></html>'
        );

        return $response->withHeader('Content-Type', 'text/html; charset=utf-8')->withHeader('Cache-Control', 'no-store');
    }

    /**
     * The client's IP, for the registration rate limit: the last X-Forwarded-For hop (added by the load balancer)
     *
     * @param Request $request
     *
     * @return string|null
     */
    private static function clientIp(Request $request): ?string
    {
        $forwarded = array_filter(array_map('trim', explode(',', $request->getHeaderLine('X-Forwarded-For'))));
        $ip = $forwarded ? end($forwarded) : ($request->getServerParams()['REMOTE_ADDR'] ?? null);

        return $ip === null ? null : substr($ip, 0, 45);
    }

    /**
     * @param Response $response
     * @param string $error
     * @param string $description
     *
     * @return Response
     */
    private static function registrationError(Response $response, string $error, string $description): Response
    {
        return self::json($response, ['error' => $error, 'error_description' => $description], 400);
    }

    /**
     * A JSON response, with CORS (the discovery and registration endpoints may be called from a browser)
     *
     * @param Response $response
     * @param array $data
     * @param int $status
     *
     * @return Response
     */
    private static function json(Response $response, array $data, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($data, JSON_UNESCAPED_SLASHES));

        return self::cors($response->withHeader('Content-Type', 'application/json')->withStatus($status));
    }

    /**
     * @param Response $response
     *
     * @return Response
     */
    private static function cors(Response $response): Response
    {
        return $response->withHeader('Access-Control-Allow-Origin', '*');
    }

}
