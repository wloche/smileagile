<?php
/**
 * Class OAuthTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use OAuth\Controller;
use OAuth\Repositories\ClientRepository;
use GuzzleHttp\Client;
use Tests\Core\IntegrationTest;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class OAuthTest
 *
 * OAuth 2.1 for the web connectors, the whole flow as a client does it: discovery, registration, login and
 * consent, the code for tokens with PKCE, /mcp with the access token, refresh, revocation in My Profile.
 *
 * Fixtures: the clients registered here, named after this class, deleted at the end with their consents and tokens.
 *
 * @package Tests\IntegrationTests
 */
class OAuthTest extends IntegrationTest
{
    use McpClientTrait;

    /** User Id to be used for the tests */
    protected ?int $userId = 1;

    /** @var string Name of the fixtures */
    private const NAME = 'OAuthTest';

    /** @var string The client's redirect URI (loopback, as the MCP Inspector) */
    private const REDIRECT_URI = 'http://localhost:6274/oauth/callback';

    /**
     * Discovery: the protected resource and authorization server metadata; /mcp says where to find them
     */
    #[Test]
    public function discovery(): void
    {
        $guest = self::guest();

        $unauthorized = $guest->post('/mcp', ['json' => new \stdClass()]);
        $this->assertEquals(401, $unauthorized->getStatusCode());
        $this->assertEquals('Bearer resource_metadata="http://localhost/.well-known/oauth-protected-resource/mcp"', $unauthorized->getHeaderLine('WWW-Authenticate'));

        foreach (['/.well-known/oauth-protected-resource/mcp', '/.well-known/oauth-protected-resource'] as $path) {
            $resource = json_decode((string) $guest->get($path)->getBody(), true);
            $this->assertEquals('http://localhost/mcp', $resource['resource'], $path);
            $this->assertEquals(['http://localhost'], $resource['authorization_servers']);
            $this->assertEquals(['read', 'write'], $resource['scopes_supported']);
        }

        $server = json_decode((string) $guest->get('/.well-known/oauth-authorization-server')->getBody(), true);
        $this->assertEquals('http://localhost', $server['issuer']);
        $this->assertEquals('http://localhost/oauth/register', $server['registration_endpoint']);
        $this->assertEquals(['S256'], $server['code_challenge_methods_supported']);
        $this->assertEquals(['none', 'client_secret_basic', 'client_secret_post'], $server['token_endpoint_auth_methods_supported'], "Public clients, and the confidential ones (an administrator's)");
        $this->assertTrue($server['client_id_metadata_document_supported'], 'Client ID Metadata Documents');
        $this->assertTrue($server['authorization_response_iss_parameter_supported'], 'RFC 9207');
    }

    /**
     * Registration: a public client; the invalid metadata refused (a client with a secret: OAuthConfidentialClientTest)
     *
     * @return array The client
     */
    #[Test]
    public function register(): array
    {
        self::deleteFixtures(Env::getDb());
        $guest = self::guest();

        $refused = [
            ['client_name' => self::NAME, 'redirect_uris' => ['http://evil.example/cb']],
            ['client_name' => self::NAME, 'redirect_uris' => ['https://client.example/cb#fragment']],
            ['client_name' => self::NAME, 'redirect_uris' => []],
            ['client_name' => self::NAME, 'redirect_uris' => array_fill(0, Controller::MAX_REDIRECT_URIS + 1, 'https://client.example/cb')],
            ['client_name' => self::NAME, 'redirect_uris' => [self::REDIRECT_URI], 'token_endpoint_auth_method' => 'private_key_jwt'],
            ['client_name' => self::NAME, 'redirect_uris' => [self::REDIRECT_URI], 'grant_types' => ['client_credentials']],
        ];
        foreach ($refused as $metadata) {
            $this->assertEquals(400, $guest->post('/oauth/register', ['json' => $metadata])->getStatusCode(), json_encode($metadata));
        }

        //--- The Gemini app's connector: 6 redirect URIs at once, on Google's relay (a connector's own ID)
        $gemini = [];
        foreach (['oauth-redirect-sandbox', 'oauth-redirect-test', 'oauth-redirect'] as $host) {
            foreach (['r', 'a'] as $path) {
                $gemini[] = "https://$host.googleusercontent.com/$path/user_bound_custom-mcp-0123456789abcdef01234567";
            }
        }
        $registered = $guest->post('/oauth/register', ['json' => ['client_name' => self::NAME . ' Gemini', 'redirect_uris' => $gemini]]);
        $this->assertEquals(201, $registered->getStatusCode(), (string) $registered->getBody());
        $this->assertSame($gemini, json_decode((string) $registered->getBody(), true)['redirect_uris']);

        $response = $guest->post('/oauth/register', ['json' => ['client_name' => self::NAME . ' <b>bold</b>', 'redirect_uris' => [self::REDIRECT_URI]]]);
        $this->assertEquals(201, $response->getStatusCode());
        $client = json_decode((string) $response->getBody(), true);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $client['client_id']);
        $this->assertEquals('none', $client['token_endpoint_auth_method']);
        $this->assertArrayNotHasKey('client_secret', $client);

        return $client;
    }

    /**
     * The registrations per hour: 20 per IP; Anthropic's range (every claude.ai user) over it, up to its own limit for
     * the whole range
     */
    #[Test]
    #[Depends('register')]
    public function registrationLimit(): void
    {
        $db = Env::getDb();
        $register = fn(string $ip) => self::guest()->post('/oauth/register', [
            'headers' => ['X-Forwarded-For' => $ip],
            'json'    => ['client_name' => self::NAME . ' limit', 'redirect_uris' => [self::REDIRECT_URI]],
        ]);

        try {
            self::insertClients($db, '192.0.2.10', Controller::MAX_REGISTRATIONS_PER_HOUR);
            self::insertClients($db, '160.79.104.10', Controller::MAX_REGISTRATIONS_PER_HOUR);

            $refused = $register('192.0.2.10');
            $this->assertEquals(429, $refused->getStatusCode(), 'another address: limited');
            $this->assertEquals('3600', $refused->getHeaderLine('Retry-After'));
            $this->assertEquals(201, $register('192.0.2.11')->getStatusCode(), 'its neighbor: not');
            $this->assertEquals(201, $register('160.79.104.10')->getStatusCode(), "Anthropic's range: over the limit per IP");

            //--- The range's own limit, its addresses together
            $count = (new ClientRepository($db))->countRecentInRange(Controller::ANTHROPIC_RANGE);
            self::insertClients($db, '160.79.111.255', Controller::MAX_ANTHROPIC_REGISTRATIONS_PER_HOUR - $count);
            $this->assertEquals(429, $register('160.79.104.20')->getStatusCode(), "Anthropic's range: its own limit");
        } finally {
            $db->prepare('delete from oauth_client where name like :name')->execute(['name' => self::NAME . ' limit%']);
        }
    }

    /**
     * Not logged in: the page reloads itself once (SameSite=strict cookie), then the login page, back here after
     *
     * @param array $client
     */
    #[Test]
    #[Depends('register')]
    public function authorizeNeedsLogin(array $client): void
    {
        $url = self::authorizeUrl($client, self::pkce()['challenge']);

        $bounce = self::guest()->get($url);
        $this->assertEquals(200, $bounce->getStatusCode());
        $this->assertStringContainsString('http-equiv="refresh"', (string) $bounce->getBody());
        $this->assertStringContainsString('_bounce=1', (string) $bounce->getBody());

        $login = self::guest()->get($url . '&_bounce=1');
        $this->assertEquals(302, $login->getStatusCode());
        $location = $login->getHeaderLine('Location');
        $this->assertStringStartsWith('/views/users/auth?back_uri=', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertStringStartsWith('/oauth/authorize?', $query['back_uri']);
        $this->assertStringContainsString('client_id=' . $client['client_id'], $query['back_uri']);
        $this->assertStringNotContainsString('_bounce', $query['back_uri']);
    }

    /**
     * Invalid requests: unknown client or redirect URI (not redirected), PKCE without S256 and another resource
     * (back to the client with an error)
     *
     * @param array $client
     */
    #[Test]
    #[Depends('register')]
    public function authorizeInvalidRequests(array $client): void
    {
        $challenge = self::pkce()['challenge'];

        $unknown = $this->get(self::authorizeUrl(['client_id' => 'unknown'] + $client, $challenge));
        $this->assertGreaterThanOrEqual(400, $unknown->getStatusCode());
        $this->assertEmpty($unknown->getHeaderLine('Location'), 'Never redirected to an unverified URI');

        $otherUri = $this->get(str_replace(urlencode(self::REDIRECT_URI), urlencode('https://evil.example/cb'), self::authorizeUrl($client, $challenge)));
        $this->assertGreaterThanOrEqual(400, $otherUri->getStatusCode());
        $this->assertEmpty($otherUri->getHeaderLine('Location'));

        foreach ([
            'plain PKCE'       => [self::authorizeUrl($client, $challenge, ['code_challenge_method' => 'plain']), 'invalid_request'],
            'no PKCE method'   => [self::authorizeUrl($client, $challenge, ['code_challenge_method' => null]), 'invalid_request'],
            'another resource' => [self::authorizeUrl($client, $challenge, ['resource' => 'https://other.example/mcp']), 'invalid_target'],
        ] as $case => [$url, $error]) {
            $query = self::redirectQuery($this->get($url));
            $this->assertEquals([$error, 'xyz'], [$query['error'] ?? null, $query['state'] ?? null], $case);
        }
    }

    /**
     * A redirect URI on localhost registered without a port (Claude Code's metadata document): any port, the code
     * exchanged; another path, scheme or host refused (not redirected)
     */
    #[Test]
    public function localhostWithoutPort(): void
    {
        $client = ['client_id' => bin2hex(random_bytes(16))];
        Env::getDb()->prepare('insert into oauth_client (client_id, name, redirect_uris) values (:client_id, :name, :redirect_uris)')
            ->execute(['client_id' => $client['client_id'], 'name' => self::NAME . ' portless', 'redirect_uris' => json_encode(['http://localhost/oauth/callback'])]);

        $code = $this->authorize($client, false);
        $tokens = $this->tokenRequest(['grant_type' => 'authorization_code', 'code' => $code['code'], 'code_verifier' => $code['verifier']] + self::clientParams($client));
        $this->assertEquals(200, $tokens['status'], (string) json_encode($tokens['body']));

        foreach (['http://localhost:6274/other/callback', 'https://localhost:6274/oauth/callback', 'http://localhost.evil.example:6274/oauth/callback'] as $uri) {
            $refused = $this->get(self::authorizeUrl($client, self::pkce()['challenge'], ['redirect_uri' => $uri]));
            $this->assertGreaterThanOrEqual(400, $refused->getStatusCode(), $uri);
            $this->assertEmpty($refused->getHeaderLine('Location'), $uri);
        }
    }

    /**
     * The consent page: the client's name escaped, its redirect host; deny, or an expired answer
     *
     * @param array $client
     */
    #[Test]
    #[Depends('register')]
    public function consentPage(array $client): void
    {
        $url = self::authorizeUrl($client, self::pkce()['challenge'], ['scope' => 'read write offline_access']);
        $page = $this->get($url);
        $html = (string) $page->getBody();

        $this->assertEquals(200, $page->getStatusCode());
        $this->assertStringContainsString('&lt;b&gt;bold&lt;/b&gt;', $html, 'The name is escaped');
        $this->assertStringNotContainsString('<b>bold</b>', $html);
        $this->assertStringContainsString('<code>localhost</code>', $html, 'The redirect host');
        $this->assertStringContainsString('name="allow_write"', $html, 'Write was requested');
        $this->assertEquals('DENY', $page->getHeaderLine('X-Frame-Options'));

        $denied = self::redirectQuery($this->post($url, self::consentForm($html, 'deny')));
        $this->assertEquals(['access_denied', 'xyz'], [$denied['error'] ?? null, $denied['state'] ?? null]);

        $forged = $this->post($url, ['decision' => 'allow', 'consent_token' => str_repeat('0', 64), 'consent_time' => (string) time()]);
        $this->assertEquals(400, $forged->getStatusCode(), 'A forged consent');

        $otherRequest = $this->post(self::authorizeUrl($client, self::pkce()['challenge']), self::consentForm($html, 'allow'));
        $this->assertEquals(400, $otherRequest->getStatusCode(), "The token is bound to the request's parameters");

        $this->assertEquals(0, self::countConsents($client['client_id']), 'No consent');
    }

    /**
     * Allowed with changes: the code for tokens (PKCE), /mcp with the access token, the write tools; refresh rotated
     *
     * @param array $client
     *
     * @return array The tokens
     */
    #[Test]
    #[Depends('register')]
    public function allowAndUse(array $client): array
    {
        $code = $this->authorize($client, true);

        //--- A wrong verifier, then the right one; the code is single use
        $this->assertEquals('invalid_grant', $this->tokenRequest(['grant_type' => 'authorization_code', 'code' => $code['code'], 'code_verifier' => self::pkce()['verifier']] + self::clientParams($client))['body']['error'] ?? null);
        $code = $this->authorize($client, true);
        $tokens = $this->tokenRequest(['grant_type' => 'authorization_code', 'code' => $code['code'], 'code_verifier' => $code['verifier'], 'resource' => 'http://localhost/mcp'] + self::clientParams($client));
        $this->assertEquals(200, $tokens['status'], json_encode($tokens['body']));
        $this->assertEquals('Bearer', $tokens['body']['token_type']);
        //--- Its lifetime: the server's, counted when the response is written (a second may have ticked since its creation)
        $ttl = (new \DateTimeImmutable('@0'))->add(new \DateInterval(\OAuth\Server::ACCESS_TOKEN_TTL))->getTimestamp();
        $this->assertLessThanOrEqual($ttl, $tokens['body']['expires_in']);
        $this->assertGreaterThanOrEqual($ttl - 5, $tokens['body']['expires_in']);
        $this->assertNotEmpty($tokens['body']['refresh_token']);
        $this->assertIssuedForThisServer($tokens['body']['access_token'], $client['client_id']);
        $this->assertEquals(400, $this->tokenRequest(['grant_type' => 'authorization_code', 'code' => $code['code'], 'code_verifier' => $code['verifier']] + self::clientParams($client))['status'], 'Single use');

        //--- The consent: an api_token row, with the scope chosen
        $consent = self::consent($client['client_id']);
        $this->assertEquals(['write', 'OAuth', $this->userId], [$consent['scope'], $consent['token_prefix'], (int) $consent['user_id']]);

        //--- /mcp with the access token: the write tools are listed
        $access = $tokens['body']['access_token'];
        $tools = array_column($this->mcpRequest($access, $this->mcpSession($access), 'tools/list')['result']['tools'], 'name');
        $this->assertContains('list_teams', $tools);
        $this->assertContains('create_survey', $tools);

        //--- Refresh: new tokens, the old refresh token can't be used again
        $refreshed = $this->tokenRequest(['grant_type' => 'refresh_token', 'refresh_token' => $tokens['body']['refresh_token']] + self::clientParams($client));
        $this->assertEquals(200, $refreshed['status'], json_encode($refreshed['body']));
        $this->assertNotEquals($access, $refreshed['body']['access_token']);
        $this->assertIssuedForThisServer($refreshed['body']['access_token'], $client['client_id']);
        $this->assertEquals(400, $this->tokenRequest(['grant_type' => 'refresh_token', 'refresh_token' => $tokens['body']['refresh_token']] + self::clientParams($client))['status'], 'Rotated');

        return ['consent_id' => (int) $consent['api_token_id']] + $refreshed['body'];
    }

    /**
     * Revoked in My Profile: the access token and the refresh token stop working
     *
     * @param array $client
     * @param array $tokens
     */
    #[Test]
    #[Depends('register')]
    #[Depends('allowAndUse')]
    public function revokedInMyProfile(array $client, array $tokens): void
    {
        $listed = json_decode((string) $this->getHttp()->get('/api/users/current/tokens')->getBody(), true);
        $mine = array_column($listed, null, 'api_token_id')[$tokens['consent_id']] ?? null;
        $this->assertNotNull($mine, 'Listed in My Profile');
        $this->assertTrue($mine['is_oauth']);

        $this->getHttp()->delete('/api/users/current/tokens/' . $tokens['consent_id']);

        $this->assertEquals(401, $this->mcpPost($tokens['access_token'], ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->getStatusCode());
        $this->assertEquals(400, $this->tokenRequest(['grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token']] + self::clientParams($client))['status']);
    }

    /**
     * Allowed without changes: a read consent, no write tool
     *
     * @param array $client
     *
     * @return string The access token
     */
    #[Test]
    #[Depends('register')]
    #[Depends('revokedInMyProfile')]
    public function allowReadOnly(array $client): string
    {
        $code = $this->authorize($client, false);
        $tokens = $this->tokenRequest(['grant_type' => 'authorization_code', 'code' => $code['code'], 'code_verifier' => $code['verifier']] + self::clientParams($client));
        $access = $tokens['body']['access_token'];

        $this->assertEquals('read', self::consent($client['client_id'])['scope']);
        $tools = array_column($this->mcpRequest($access, $this->mcpSession($access), 'tools/list')['result']['tools'], 'name');
        $this->assertContains('list_teams', $tools);
        $this->assertNotContains('create_survey', $tools);

        //--- A personal access token's route doesn't take the login JWT, nor does it take a forged OAuth one
        $this->assertEquals(401, $this->mcpPost($access . 'x', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->getStatusCode());

        return $access;
    }

    /**
     * /mcp takes the tokens issued for it only (RFC 8707): signed with the server's key, another audience or another
     * issuer refused; a token issued before the audience (the client in it, no issuer) accepted until it expires
     *
     * @param array $client
     * @param string $access
     */
    #[Test]
    #[Depends('register')]
    #[Depends('allowReadOnly')]
    public function issuedForThisServer(array $client, string $access): void
    {
        $claims = self::claims($access);
        $tools = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'];

        //--- The same token, signed again: accepted (the check itself), then its audience or its issuer changed
        $this->assertEquals(200, $this->mcpPost(self::signed($claims), $tools, $this->mcpSession($access))->getStatusCode());
        $this->assertEquals(401, $this->mcpPost(self::signed(['aud' => 'https://elsewhere.example/mcp'] + $claims), $tools)->getStatusCode(), 'Another audience');
        $this->assertEquals(401, $this->mcpPost(self::signed(['aud' => $client['client_id']] + $claims), $tools)->getStatusCode(), 'The client as the audience, with an issuer');
        $this->assertEquals(401, $this->mcpPost(self::signed(['iss' => 'https://elsewhere.example'] + $claims), $tools)->getStatusCode(), 'Another issuer');
        $withoutClient = $claims;
        unset($withoutClient['client_id']);
        $this->assertEquals(401, $this->mcpPost(self::signed($withoutClient), $tools)->getStatusCode(), 'No client');

        //--- Issued before: league's token, the client as its audience, no issuer
        $before = ['aud' => $client['client_id']] + $claims;
        unset($before['iss'], $before['client_id']);
        $before = self::signed($before);
        $this->assertEquals(200, $this->mcpPost($before, $tools, $this->mcpSession($before))->getStatusCode(), 'Issued before the audience');
    }

    /**
     * Delete the clients, their consents and tokens
     */
    #[Test]
    #[Depends('issuedForThisServer')]
    public function deleteTheFixtures(): void
    {
        self::deleteFixtures(Env::getDb());

        $stmt = Env::getDb()->prepare('select count(*) from oauth_client where name like :name');
        $stmt->execute(['name' => self::NAME . '%']);
        $this->assertEquals(0, (int) $stmt->fetchColumn());
    }

    /**
     * Log in, consent, and get a code
     *
     * @param array $client
     * @param bool $allowWrite
     *
     * @return array{code: string, verifier: string}
     */
    private function authorize(array $client, bool $allowWrite): array
    {
        $pkce = self::pkce();
        $url = self::authorizeUrl($client, $pkce['challenge'], ['scope' => 'read write']);
        $form = self::consentForm((string) $this->get($url)->getBody(), 'allow') + ($allowWrite ? ['allow_write' => '1'] : []);

        $query = self::redirectQuery($this->post($url, $form));
        $this->assertArrayHasKey('code', $query, json_encode($query));
        $this->assertEquals('xyz', $query['state']);
        $this->assertEquals('http://localhost', $query['iss'] ?? null, 'The issuer (RFC 9207)');

        return ['code' => $query['code'], 'verifier' => $pkce['verifier']];
    }

    /**
     * An access token issued for this server: its issuer, the MCP server as its audience, its client in `client_id`
     *
     * @param string $accessToken
     * @param string $clientId
     */
    private function assertIssuedForThisServer(string $accessToken, string $clientId): void
    {
        $claims = self::claims($accessToken);
        $this->assertEquals('http://localhost', $claims['iss'] ?? null, 'The issuer');
        $this->assertEquals('http://localhost/mcp', $claims['aud'] ?? null, 'The audience: the MCP server');
        $this->assertEquals($clientId, $claims['client_id'] ?? null, 'The client');
    }

    /**
     * A JWT's claims, not checked
     *
     * @param string $jwt
     *
     * @return array<string, mixed>
     */
    private static function claims(string $jwt): array
    {
        return (array) json_decode(base64_decode(strtr(explode('.', $jwt)[1], '-_', '+/')), true);
    }

    /**
     * A JWT signed with the server's key, f.e. an access token with claims changed
     *
     * @param array<string, mixed> $claims
     *
     * @return string
     */
    private static function signed(array $claims): string
    {
        $encode = static fn (string $json): string => rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
        $unsigned = $encode((string) json_encode(['typ' => 'JWT', 'alg' => 'RS256'])) . '.' . $encode((string) json_encode($claims));
        openssl_sign($unsigned, $signature, \OAuth\Keys::privateKey(), OPENSSL_ALGO_SHA256);

        return $unsigned . '.' . $encode($signature);
    }

    /**
     * POST /oauth/token, form encoded as the clients do
     *
     * @param array $params
     *
     * @return array{status: int, body: array}
     */
    private function tokenRequest(array $params): array
    {
        $response = self::guest()->post('/oauth/token', ['form_params' => $params]);

        return ['status' => $response->getStatusCode(), 'body' => (array) json_decode((string) $response->getBody(), true)];
    }

    /**
     * GET as the logged in user, without following the redirects
     *
     * @param string $url
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    private function get(string $url): \Psr\Http\Message\ResponseInterface
    {
        return $this->getHttp()->get($url, ['allow_redirects' => false, 'http_errors' => false]);
    }

    /**
     * POST a form as the logged in user, without following the redirects
     *
     * @param string $url
     * @param array $form
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    private function post(string $url, array $form): \Psr\Http\Message\ResponseInterface
    {
        return $this->getHttp()->post($url, ['form_params' => $form, 'allow_redirects' => false, 'http_errors' => false]);
    }

    /**
     * The authorization URL
     *
     * @param array $client
     * @param string $challenge
     * @param array $params Added or replaced; null removes
     *
     * @return string
     */
    private static function authorizeUrl(array $client, string $challenge, array $params = []): string
    {
        $params = array_filter($params + [
            'response_type'         => 'code',
            'client_id'             => $client['client_id'],
            'redirect_uri'          => self::REDIRECT_URI,
            'code_challenge'        => $challenge,
            'code_challenge_method' => 'S256',
            'state'                 => 'xyz',
        ], static fn ($value) => $value !== null);

        return '/oauth/authorize?' . http_build_query($params);
    }

    /**
     * The consent form's fields, from the page
     *
     * @param string $html
     * @param string $decision allow or deny
     *
     * @return array
     */
    private static function consentForm(string $html, string $decision): array
    {
        preg_match('/name="consent_token" value="([0-9a-f]+)"/', $html, $token);
        preg_match('/name="consent_time" value="(\d+)"/', $html, $time);

        return ['decision' => $decision, 'consent_token' => $token[1] ?? '', 'consent_time' => $time[1] ?? ''];
    }

    /**
     * The query of a redirect to the client
     *
     * @param \Psr\Http\Message\ResponseInterface $response
     *
     * @return array
     */
    private static function redirectQuery(\Psr\Http\Message\ResponseInterface $response): array
    {
        $location = $response->getHeaderLine('Location');
        if (!str_starts_with($location, self::REDIRECT_URI)) {
            return ['status' => $response->getStatusCode(), 'location' => $location, 'body' => substr((string) $response->getBody(), 0, 300)];
        }
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        return $query;
    }

    /**
     * A PKCE verifier and its S256 challenge
     *
     * @return array{verifier: string, challenge: string}
     */
    private static function pkce(): array
    {
        $verifier = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');

        return ['verifier' => $verifier, 'challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=')];
    }

    /**
     * @param array $client
     *
     * @return array
     */
    private static function clientParams(array $client): array
    {
        return ['client_id' => $client['client_id'], 'redirect_uri' => self::REDIRECT_URI];
    }

    /**
     * A client without cookies, not following the redirects
     *
     * @return Client
     */
    private static function guest(): Client
    {
        return new Client(['base_uri' => 'http://localhost/', 'http_errors' => false, 'allow_redirects' => false]);
    }

    /**
     * The client's last consent
     *
     * @param string $clientId
     *
     * @return array
     */
    private static function consent(string $clientId): array
    {
        $stmt = Env::getDb()->prepare('select * from api_token where oauth_client_id = :client_id order by api_token_id desc limit 1');
        $stmt->execute(['client_id' => $clientId]);

        return (array) $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    /**
     * @param string $clientId
     *
     * @return int
     */
    private static function countConsents(string $clientId): int
    {
        $stmt = Env::getDb()->prepare('select count(*) from api_token where oauth_client_id = :client_id');
        $stmt->execute(['client_id' => $clientId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Clients registered from an IP, now (the registration limit's fixtures)
     *
     * @param \PDO $db
     * @param string $ip
     * @param int $count
     */
    private static function insertClients(\PDO $db, string $ip, int $count): void
    {
        $insert = $db->prepare('insert into oauth_client (client_id, name, redirect_uris, created_ip) values (:client_id, :name, :redirect_uris, :ip)');
        for ($i = 0; $i < $count; $i++) {
            $insert->execute(['client_id' => bin2hex(random_bytes(16)), 'name' => self::NAME . ' limit', 'redirect_uris' => json_encode([self::REDIRECT_URI]), 'ip' => $ip]);
        }
    }

    /**
     * Delete the clients: their consents, codes and tokens are deleted with them
     *
     * @param \PDO $db
     */
    private static function deleteFixtures(\PDO $db): void
    {
        $db->prepare('delete from oauth_client where name like :name')->execute(['name' => self::NAME . '%']);
    }

}
