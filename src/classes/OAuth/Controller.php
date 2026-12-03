<?php
/**
 * Class Controller
 *
 * @package OAuth
 */

declare(strict_types=1);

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
 * OAuth 2.1 for the web connectors, per the MCP authorization specification:
 * - discovery: protected resource metadata (RFC 9728) and authorization server metadata (RFC 8414)
 * - dynamic client registration (RFC 7591): public clients, https or loopback redirect URIs, rate limited per IP; the
 *   clients never used removed after a week
 * - or Client ID Metadata Documents: the client ID is the https URL of its metadata, fetched and checked
 *   (ClientMetadata, Repositories\ClientRepository), no registration
 * - authorization: login, then a consent page; authorization code with PKCE (S256 only); the responses name the
 *   issuer (RFC 9207: `iss`)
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

    /** Clients registered per IP and per hour */
    public const int MAX_REGISTRATIONS_PER_HOUR = 20;
    /** Anthropic's outbound addresses: Claude's hosted apps (claude.ai, Desktop, mobile) register from them, every user's connection */
    public const string ANTHROPIC_RANGE = '160.79.104.0/21';
    /** Clients registered from Anthropic's range per hour, the whole range together */
    public const int MAX_ANTHROPIC_REGISTRATIONS_PER_HOUR = 500;
    /** Redirect URIs per client: the Gemini app's connector registers 6 (Google's relay: its sandbox, test and production
     *  callbacks, each under /r/ and /a/) */
    public const int MAX_REDIRECT_URIS = 10;
    /** The token endpoint's client authentications: none (public), the secret in HTTP Basic or in the body */
    public const array TOKEN_AUTH_METHODS = ['none', 'client_secret_basic', 'client_secret_post'];
    /** Length of a client name (`api_token.name`) */
    public const int MAX_NAME_LENGTH = 100;
    /** Seconds to answer the consent page */
    public const int CONSENT_TTL = 600;
    /** Query parameter of the reload by the site itself, so that the SameSite=strict login cookie is sent */
    public const string BOUNCE = '_bounce';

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
        $base = \Core\Request::baseUrl($request);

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
        $base = \Core\Request::baseUrl($request);

        return self::json($response, [
            'issuer'                                         => $base,
            'authorization_endpoint'                         => $base . '/oauth/authorize',
            'token_endpoint'                                 => $base . '/oauth/token',
            'registration_endpoint'                          => $base . '/oauth/register',
            'scopes_supported'                               => ApiToken::SCOPES,
            'response_types_supported'                       => ['code'],
            'response_modes_supported'                       => ['query'],
            'grant_types_supported'                          => ['authorization_code', 'refresh_token'],
            //--- none: the public clients; a secret: the confidential ones, created by an administrator
            'token_endpoint_auth_methods_supported'          => self::TOKEN_AUTH_METHODS,
            'code_challenge_methods_supported'               => ['S256'],
            'client_id_metadata_document_supported'          => true,
            'authorization_response_iss_parameter_supported' => true,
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

        //--- Public clients (no secret), or a secret when the client asks for one (the discovery announces them)
        $authMethod = $body['token_endpoint_auth_method'] ?? 'none';
        if (!in_array($authMethod, self::TOKEN_AUTH_METHODS, true)) {
            return self::registrationError($response, 'invalid_client_metadata', '"token_endpoint_auth_method": ' . implode(', ', self::TOKEN_AUTH_METHODS));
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

        //--- The limit per IP; Anthropic's range shared by all of Claude's users: its own limit, for the whole range
        $ip = self::clientIp($request);
        $clients = new Repositories\ClientRepository($this->getModule('db'), $ip);
        //--- The clients never used, first (some clients register at every session)
        $clients->deleteUnused();
        $tooMany = \Core\Request::ipInRange($ip, self::ANTHROPIC_RANGE)
            ? $clients->countRecentInRange(self::ANTHROPIC_RANGE) >= self::MAX_ANTHROPIC_REGISTRATIONS_PER_HOUR
            : $clients->countRecentByIp($ip) >= self::MAX_REGISTRATIONS_PER_HOUR;
        if ($tooMany) {
            return self::json($response, ['error' => 'too_many_requests', 'error_description' => 'Too many registrations, retry later'], 429)
                ->withHeader('Retry-After', '3600');
        }

        $client = $clients->register($name, $uris, (string) $ip, $authMethod !== 'none');

        //--- The secret in this response only (RFC 7591), it doesn't expire
        return self::json($response, [
            'client_id'                  => $client['client_id'],
            'client_id_issued_at'        => time(),
        ] + ($client['client_secret'] === null ? [] : [
            'client_secret'              => $client['client_secret'],
            'client_secret_expires_at'   => 0,
        ]) + [
            'client_name'                => $name,
            'redirect_uris'              => array_values($uris),
            'grant_types'                => ['authorization_code', 'refresh_token'],
            'response_types'             => ['code'],
            'token_endpoint_auth_method' => $authMethod,
        ], 201)->withHeader('Cache-Control', 'no-store');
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
        $redirectUri = $request->getQueryParams()['redirect_uri'] ?? null;
        $server = Server::authorization($db, \Core\Request::baseUrl($request), self::clientIp($request), is_string($redirectUri) ? $redirectUri : null);
        $request = self::withKnownScopes($request);
        $query = self::canonicalQuery($request);

        try {
            $authRequest = $server->validateAuthorizationRequest($request);
        } catch (OAuthServerException $e) {
            //--- Unknown client or redirect URI: never redirected (an error page), else back to the client
            return $e->generateHttpResponse($response);
        }

        //--- PKCE, S256 only; optional for a confidential client (its secret at the token endpoint: f.e. Gemini Enterprise)
        $method = $authRequest->getCodeChallengeMethod();
        $withoutPkce = ($method === null || $method === '') && $authRequest->getCodeChallenge() === null && $authRequest->getClient()->isConfidential();
        if ($method !== 'S256' && !$withoutPkce) {
            return self::withIssuer($request, self::errorRedirect($response, $authRequest, 'invalid_request', 'PKCE with S256 is required'));
        }
        $resource = $request->getQueryParams()['resource'] ?? null;
        if ($resource !== null && !self::isThisResource($request, $resource)) {
            return self::withIssuer($request, self::errorRedirect($response, $authRequest, 'invalid_target', 'The resource must be ' . \Core\Request::baseUrl($request) . '/mcp'));
        }

        //--- Logged in? The SameSite=strict cookie isn't sent when coming from the client's site: reload from here once
        $userId = \Auth\Jwt::loggedUserId($request);
        if ($userId !== null && !(new \Users\Mapper($db))->isActive($userId)) {
            //--- Deactivated (or deleted) since signing in: signed in again, which refuses an inactive account
            $userId = null;
        }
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
                return self::withIssuer($request, self::errorRedirect($response, $authRequest, 'access_denied', 'The user denied the access'));
            }

            $scope = ($writeRequested && ($body['allow_write'] ?? '') === '1') ? ApiToken::SCOPE_WRITE : ApiToken::SCOPE_READ;
            $consentId = (new \ApiTokens\Mapper($db))->consent($userId, $client->getIdentifier(), $client->getName(), $scope);

            $authRequest->setUser(new Entities\User($consentId));
            $authRequest->setAuthorizationApproved(true);

            return self::withIssuer($request, $server->completeAuthorizationRequest($authRequest, $response));
        }

        $time = (string) time();
        $this->getModule('view')->render($response->withStatus($allowed ? 200 : 403), 'oauth.consent.html', [
            'page_title'      => _('Connect an AI assistant'),
            'allowed'         => $allowed,
            'client_name'     => $client->getName(),
            //--- A metadata document's client: its host, who published it (the draft, 10.6); a name is anyone's
            'client_host'     => ClientMetadata::isUrl($client->getIdentifier()) ? (string) parse_url($client->getIdentifier(), PHP_URL_HOST) : null,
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
            return self::cors(self::json($response, ['error' => 'invalid_target', 'error_description' => 'The resource must be ' . \Core\Request::baseUrl($request) . '/mcp'], 400));
        }

        try {
            $response = Server::authorization($this->getModule('db'), \Core\Request::baseUrl($request), self::clientIp($request))->respondToAccessTokenRequest($request, $response);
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
    private static function isValidConsent(int $userId, string $query, #[\SensitiveParameter] string $token, string $time): bool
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
        return is_string($resource) && rtrim($resource, '/') === \Core\Request::baseUrl($request) . '/mcp';
    }

    /**
     * A redirect URI a client can register (or a metadata document list): https, or http on the loopback; no fragment
     *
     * @param string $uri
     *
     * @return bool
     */
    public static function isValidRedirectUri(string $uri): bool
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
     * An authorization response back to the client, its issuer added (RFC 9207: a client talking to several servers
     * knows which answered; the metadata documents' draft requires it)
     *
     * @param Request $request
     * @param Response $response
     *
     * @return Response
     */
    private static function withIssuer(Request $request, Response $response): Response
    {
        $location = $response->getHeaderLine('Location');
        if ($location === '' || preg_match('/[?&]iss=/', $location)) {
            return $response;
        }
        [$uri, $fragment] = array_pad(explode('#', $location, 2), 2, null);
        $uri .= (str_contains($uri, '?') ? '&' : '?') . 'iss=' . rawurlencode(\Core\Request::baseUrl($request));

        return $response->withHeader('Location', $uri . ($fragment !== null ? '#' . $fragment : ''));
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
        $response->getBody()->write((string) json_encode($data, JSON_UNESCAPED_SLASHES));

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
