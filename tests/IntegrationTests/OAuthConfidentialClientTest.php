<?php
/**
 * Class OAuthConfidentialClientTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use GuzzleHttp\Client;
use League\OAuth2\Server\CryptTrait;
use OAuth\Keys;
use OAuth\Repositories\ClientRepository;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use Tests\Core\IntegrationTest;

/**
 * Class OAuthConfidentialClientTest
 *
 * A confidential OAuth client (Admin\OAuthClientsApiController), as Gemini Enterprise's: created by a site administrator,
 * its secret shown once; the authorization code without PKCE (with it too), the token endpoint checking the secret in
 * HTTP Basic or in the body (without it: invalid_request, a wrong one: invalid_client); its secret rotated, the previous one refused; deleted, its users disconnected; never
 * removed as unused. A client registered dynamically with a secret, as the Gemini app's. The public clients unchanged (OAuthTest)
 *
 * Fixtures: the clients named after this class, deleted at the end with their consents and tokens
 *
 * @package Tests\IntegrationTests
 */
class OAuthConfidentialClientTest extends IntegrationTest
{

    /** User Id to be used for the tests: a site administrator */
    protected ?int $userId = 1;

    /** @var int Another user, not an administrator */
    private const USER_2 = 2;

    /** @var string Name of the fixtures */
    private const NAME = 'OAuthConfidentialClientTest';

    /** @var string Its redirect URI (Gemini Enterprise's) */
    private const REDIRECT_URI = 'https://vertexaisearch.cloud.google.com/oauth-redirect';

    /** @var string The administration's address */
    private const URI = '/api/admin/oauth-clients';

    /**
     * Created by an administrator: its ID, its secret in the response only; listed without it; the input checked
     *
     * @return array{client_id: string, client_secret: string}
     */
    #[Test]
    public function create(): array
    {
        self::deleteFixtures();
        foreach ([
            ['redirect_uris' => [self::REDIRECT_URI]],
            ['name' => self::NAME, 'redirect_uris' => []],
            ['name' => self::NAME, 'redirect_uris' => ['http://evil.example/cb']],
            ['name' => self::NAME, 'redirect_uris' => array_fill(0, 11, self::REDIRECT_URI)],
        ] as $invalid) {
            $this->assertSame(400, $this->getHttp()->post(self::URI, ['json' => $invalid, 'http_errors' => false])->getStatusCode(), (string) json_encode($invalid));
        }

        $response = $this->getHttp()->post(self::URI, ['json' => ['name' => self::NAME, 'redirect_uris' => [self::REDIRECT_URI]]]);
        $this->assertSame(201, $response->getStatusCode());
        $client = (array) json_decode((string) $response->getBody(), true);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $client['client_id']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $client['client_secret']);

        $listed = array_column((array) json_decode((string) $this->getHttp()->get(self::URI)->getBody(), true), null, 'client_id');
        $this->assertSame(self::NAME, $listed[$client['client_id']]['name']);
        $this->assertSame([self::REDIRECT_URI], $listed[$client['client_id']]['redirect_uris']);
        $this->assertArrayNotHasKey('client_secret', $listed[$client['client_id']], 'Never its secret again');
        $this->assertStringNotContainsString($client['client_secret'], (string) $this->getHttp()->get(self::URI)->getBody());

        return $client;
    }

    /**
     * Not an administrator: refused (the list, a creation, a rotation, a deletion)
     *
     * @param array{client_id: string, client_secret: string} $client
     */
    #[Test]
    #[Depends('create')]
    public function administratorsOnly(array $client): void
    {
        $this->userId = self::USER_2;
        $http = $this->getHttp();

        $this->assertSame(403, $http->get(self::URI, ['http_errors' => false])->getStatusCode());
        $this->assertSame(403, $http->post(self::URI, ['json' => ['name' => self::NAME . ' 2', 'redirect_uris' => [self::REDIRECT_URI]], 'http_errors' => false])->getStatusCode());
        $this->assertSame(403, $http->post(self::URI . "/{$client['client_id']}/secret", ['http_errors' => false])->getStatusCode());
        $this->assertSame(403, $http->delete(self::URI . "/{$client['client_id']}", ['http_errors' => false])->getStatusCode());
        $this->assertSame(401, self::guest()->get(self::URI)->getStatusCode(), 'Not signed in');
    }

    /**
     * The authorization code without PKCE (Gemini Enterprise's checkbox off); the token endpoint: the secret in HTTP
     * Basic or in the body, a missing or wrong one refused; with PKCE too
     *
     * @param array{client_id: string, client_secret: string} $client
     *
     * @return array{refresh_token: string, access_token: string}
     */
    #[Test]
    #[Depends('create')]
    public function tokenWithItsSecret(array $client): array
    {
        //--- Refused: without its secret (league: the parameter missing), with a wrong one
        $refused = [
            'no secret'    => [[], [], 400, 'invalid_request'],
            'wrong secret' => [['client_secret' => str_repeat('0', 64)], [], 401, 'invalid_client'],
            'wrong Basic'  => [[], ['auth' => [$client['client_id'], str_repeat('0', 64)]], 401, 'invalid_client'],
        ];
        foreach ($refused as $case => [$params, $options, $status, $error]) {
            $answer = $this->tokenRequest(['grant_type' => 'authorization_code', 'code' => $this->authorize($client), 'client_id' => $client['client_id'], 'redirect_uri' => self::REDIRECT_URI] + $params, $options);
            $this->assertSame($status, $answer['status'], $case . ': ' . json_encode($answer['body']));
            $this->assertSame($error, $answer['body']['error'] ?? null, $case);
        }

        //--- HTTP Basic (Gemini Enterprise's default)
        $basic = $this->tokenRequest(
            ['grant_type' => 'authorization_code', 'code' => $this->authorize($client), 'redirect_uri' => self::REDIRECT_URI],
            ['auth' => [$client['client_id'], $client['client_secret']]]
        );
        $this->assertSame(200, $basic['status'], (string) json_encode($basic['body']));
        $this->assertNotEmpty($basic['body']['access_token']);

        //--- In the body
        $post = $this->tokenRequest(['grant_type' => 'authorization_code', 'code' => $this->authorize($client), 'redirect_uri' => self::REDIRECT_URI,
            'client_id' => $client['client_id'], 'client_secret' => $client['client_secret']]);
        $this->assertSame(200, $post['status'], (string) json_encode($post['body']));

        //--- With PKCE too
        $verifier = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $pkce = $this->tokenRequest(['grant_type' => 'authorization_code', 'code' => $this->authorize($client, $challenge), 'redirect_uri' => self::REDIRECT_URI,
            'code_verifier' => $verifier, 'client_id' => $client['client_id'], 'client_secret' => $client['client_secret']]);
        $this->assertSame(200, $pkce['status'], (string) json_encode($pkce['body']));

        $mcp = self::guest()->post('/mcp', ['headers' => ['Authorization' => "Bearer {$basic['body']['access_token']}", 'Accept' => 'application/json, text/event-stream'],
            'json' => ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => '2025-11-25', 'capabilities' => new \stdClass(), 'clientInfo' => ['name' => self::NAME, 'version' => '1']]]]);
        $this->assertSame(200, $mcp->getStatusCode(), 'The MCP server with its access token');

        return ['refresh_token' => $basic['body']['refresh_token'], 'access_token' => $basic['body']['access_token']];
    }

    /**
     * Its secret rotated: the previous one refused at once, the new one accepted (the refresh token grant), its users
     * still connected
     *
     * @param array{client_id: string, client_secret: string} $client
     * @param array{refresh_token: string, access_token: string} $tokens
     *
     * @return array{client_id: string, client_secret: string, access_token: string, refresh_token: string}
     */
    #[Test]
    #[Depends('create')]
    #[Depends('tokenWithItsSecret')]
    public function rotate(array $client, array $tokens): array
    {
        $rotated = (array) json_decode((string) $this->getHttp()->post(self::URI . "/{$client['client_id']}/secret")->getBody(), true);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $rotated['client_secret']);
        $this->assertNotSame($client['client_secret'], $rotated['client_secret']);

        $old = $this->tokenRequest(['grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token']], ['auth' => [$client['client_id'], $client['client_secret']]]);
        $this->assertSame(401, $old['status'], 'The previous secret refused');

        $new = $this->tokenRequest(['grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token']], ['auth' => [$client['client_id'], $rotated['client_secret']]]);
        $this->assertSame(200, $new['status'], (string) json_encode($new['body']));
        $this->assertSame($tokens['refresh_token'], $new['body']['refresh_token'] ?? null, 'Its refresh token kept');

        $this->assertSame(404, $this->getHttp()->post(self::URI . '/' . str_repeat('a', 32) . '/secret', ['http_errors' => false])->getStatusCode(), 'Unknown');

        return ['client_id' => $client['client_id'], 'client_secret' => $rotated['client_secret'], 'access_token' => (string) $new['body']['access_token'],
            'refresh_token' => $tokens['refresh_token']];
    }

    /**
     * Never removed as unused (a week without consent: a public client would be)
     *
     * @param array{client_id: string, client_secret: string} $client
     */
    #[Test]
    #[Depends('create')]
    public function neverRemovedAsUnused(array $client): void
    {
        $db = Env::getDb();
        $db->prepare('insert into oauth_client (client_id, name, redirect_uris, client_secret_hash, created_on) values (:id, :name, :uris, :hash, NOW() - INTERVAL 30 DAY)')
            ->execute(['id' => str_repeat('c', 32), 'name' => self::NAME . ' unused', 'uris' => json_encode([self::REDIRECT_URI]), 'hash' => password_hash('x', PASSWORD_DEFAULT)]);

        (new ClientRepository($db))->deleteUnused();

        $stmt = $db->prepare('select count(*) from oauth_client where client_id = :id');
        $stmt->execute(['id' => str_repeat('c', 32)]);
        $this->assertSame(1, (int) $stmt->fetchColumn());
    }

    /**
     * Registered dynamically with a secret (the Gemini app's connector): the secret in the response only, checked at
     * the token endpoint; not an administrator's client (not listed, no rotation nor deletion there), removed when unused
     */
    #[Test]
    public function registeredWithASecret(): void
    {
        $register = fn(string $method): ResponseInterface => self::guest()->post('/oauth/register', ['json' => [
            'client_name' => self::NAME . " registered $method", 'redirect_uris' => [self::REDIRECT_URI], 'token_endpoint_auth_method' => $method,
        ]]);
        $response = $register('client_secret_basic');
        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame('no-store', $response->getHeaderLine('Cache-Control'));
        $client = (array) json_decode((string) $response->getBody(), true);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $client['client_secret'] ?? '');
        $this->assertSame(0, $client['client_secret_expires_at'] ?? null);
        $this->assertSame('client_secret_basic', $client['token_endpoint_auth_method']);

        //--- Its secret at the token endpoint, PKCE optional; a wrong one refused
        $code = $this->authorize($client);
        $wrong = $this->tokenRequest(['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => self::REDIRECT_URI], ['auth' => [$client['client_id'], str_repeat('0', 64)]]);
        $this->assertSame(401, $wrong['status'], 'A wrong secret');
        $tokens = $this->tokenRequest(['grant_type' => 'authorization_code', 'code' => $this->authorize($client), 'redirect_uri' => self::REDIRECT_URI], ['auth' => [$client['client_id'], $client['client_secret']]]);
        $this->assertSame(200, $tokens['status'], (string) json_encode($tokens['body']));

        //--- Not an administrator's client
        $this->assertStringNotContainsString($client['client_id'], (string) $this->getHttp()->get(self::URI)->getBody(), 'Not listed');
        $this->assertSame(404, $this->getHttp()->post(self::URI . "/{$client['client_id']}/secret", ['http_errors' => false])->getStatusCode(), 'No rotation');
        $this->assertSame(404, $this->getHttp()->delete(self::URI . "/{$client['client_id']}", ['http_errors' => false])->getStatusCode(), 'No deletion');

        //--- In the body too; removed when unused, as the public clients (the first one kept: its consent)
        $post = (array) json_decode((string) $register('client_secret_post')->getBody(), true);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $post['client_secret'] ?? '');
        $db = Env::getDb();
        $db->prepare('update oauth_client set created_on = NOW() - INTERVAL 30 DAY where client_id in (:post, :basic)')
            ->execute(['post' => $post['client_id'], 'basic' => $client['client_id']]);
        (new ClientRepository($db))->deleteUnused();
        $stmt = $db->prepare('select client_id from oauth_client where client_id in (:post, :basic)');
        $stmt->execute(['post' => $post['client_id'], 'basic' => $client['client_id']]);
        $this->assertSame([$client['client_id']], $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Its refresh token kept (Google's persistent linking): the same one returned and usable again, its stored expiry
     * extended and checked (not the one in it), the previous access token revoked at each refresh; its consent revoked,
     * refused. A public client's rotated: OAuthTest
     *
     * @param array{client_id: string, client_secret: string, access_token: string, refresh_token: string} $client
     */
    #[Test]
    #[Depends('rotate')]
    public function refreshTokenKept(array $client): void
    {
        $db = Env::getDb();
        $refresh = fn(string $token): array => $this->tokenRequest(['grant_type' => 'refresh_token', 'refresh_token' => $token], ['auth' => [$client['client_id'], $client['client_secret']]]);
        $payload = (array) self::crypt($client['refresh_token']);
        $id = (string) $payload['refresh_token_id'];
        $setExpiry = fn(string $expiry) => $db->prepare("update oauth_refresh_token set expires_on = $expiry where identifier = :id")->execute(['id' => $id]);

        //--- Refreshed twice: the same refresh token, a new access token each time, the previous one refused
        $setExpiry('NOW() + INTERVAL 1 DAY');
        $first = $refresh($client['refresh_token']);
        $this->assertSame(200, $first['status'], (string) json_encode($first['body']));
        $this->assertSame($client['refresh_token'], $first['body']['refresh_token'] ?? null);
        $stmt = $db->prepare('select expires_on > NOW() + INTERVAL 29 DAY from oauth_refresh_token where identifier = :id');
        $stmt->execute(['id' => $id]);
        $this->assertSame(1, (int) $stmt->fetchColumn(), 'Its expiry extended');

        $second = $refresh($client['refresh_token']);
        $this->assertSame(200, $second['status'], (string) json_encode($second['body']));
        $this->assertSame($client['refresh_token'], $second['body']['refresh_token'] ?? null);
        $this->assertNotSame($first['body']['access_token'], $second['body']['access_token']);
        $this->assertSame(401, $this->mcpStatus((string) $first['body']['access_token']), 'The previous access token revoked');
        $this->assertSame(200, $this->mcpStatus((string) $second['body']['access_token']));

        //--- Its stored expiry counts: the one in it passed, still accepted; the stored one passed, refused
        $this->assertSame(200, $refresh((string) self::crypt(['expire_time' => time() - 60] + $payload))['status'], 'The expiry in it ignored');
        $setExpiry('NOW() - INTERVAL 1 MINUTE');
        $expired = $refresh($client['refresh_token']);
        $this->assertSame(400, $expired['status']);
        $this->assertSame('invalid_grant', $expired['body']['error'] ?? null);
        $setExpiry('NOW() + INTERVAL 30 DAY');

        //--- Its consent revoked (My Profile): refused
        $this->assertSame(200, $refresh($client['refresh_token'])['status']);
        $db->prepare('update api_token set revoked_on = NOW() where api_token_id = (select api_token_id from oauth_refresh_token where identifier = :id)')
            ->execute(['id' => $id]);
        $this->assertSame(400, $refresh($client['refresh_token'])['status'], 'Its consent revoked');
    }

    /**
     * Deleted: its users disconnected (their tokens refused, the kept refresh token too), the client unknown
     *
     * @param array{client_id: string, client_secret: string, access_token: string, refresh_token: string} $client
     */
    #[Test]
    #[Depends('rotate')]
    public function delete(array $client): void
    {
        $this->assertSame(204, $this->getHttp()->delete(self::URI . "/{$client['client_id']}")->getStatusCode());
        $this->assertSame(404, $this->getHttp()->delete(self::URI . "/{$client['client_id']}", ['http_errors' => false])->getStatusCode());

        $mcp = self::guest()->post('/mcp', ['headers' => ['Authorization' => "Bearer {$client['access_token']}"], 'json' => new \stdClass()]);
        $this->assertSame(401, $mcp->getStatusCode(), 'Its tokens refused');
        $refresh = $this->tokenRequest(['grant_type' => 'refresh_token', 'refresh_token' => $client['refresh_token']], ['auth' => [$client['client_id'], $client['client_secret']]]);
        $this->assertSame(401, $refresh['status'], 'Its refresh token refused');

        self::deleteFixtures();
    }

    /**
     * Sign in, consent, a code: without PKCE, or with its challenge
     *
     * @param array{client_id: string, client_secret: string} $client
     * @param string|null $challenge
     *
     * @return string The code
     */
    private function authorize(array $client, ?string $challenge = null): string
    {
        $url = '/oauth/authorize?' . http_build_query(array_filter([
            'response_type'         => 'code',
            'client_id'             => $client['client_id'],
            'redirect_uri'          => self::REDIRECT_URI,
            'scope'                 => 'read',
            'state'                 => 'xyz',
            'code_challenge'        => $challenge,
            'code_challenge_method' => $challenge === null ? null : 'S256',
        ]));
        $page = $this->getHttp()->get($url, ['allow_redirects' => false, 'http_errors' => false]);
        $this->assertSame(200, $page->getStatusCode(), 'The consent page');
        preg_match('/name="consent_token" value="([0-9a-f]+)"/', (string) $page->getBody(), $token);
        preg_match('/name="consent_time" value="(\d+)"/', (string) $page->getBody(), $time);

        $allowed = $this->getHttp()->post($url, ['form_params' => ['decision' => 'allow', 'consent_token' => $token[1] ?? '', 'consent_time' => $time[1] ?? ''],
            'allow_redirects' => false, 'http_errors' => false]);
        $location = $allowed->getHeaderLine('Location');
        $this->assertStringStartsWith(self::REDIRECT_URI . '?', $location, (string) $allowed->getBody());
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('http://localhost', $query['iss'] ?? null, 'The issuer (RFC 9207)');

        return (string) $query['code'];
    }

    /**
     * POST /oauth/token, form encoded
     *
     * @param array<string, string> $params
     * @param array<string, mixed> $options F.e. HTTP Basic (`auth`)
     *
     * @return array{status: int, body: array<string, mixed>}
     */
    private function tokenRequest(array $params, array $options = []): array
    {
        $response = self::guest()->post('/oauth/token', ['form_params' => $params] + $options);

        return ['status' => $response->getStatusCode(), 'body' => (array) json_decode((string) $response->getBody(), true)];
    }

    /**
     * /mcp's answer to an access token (initialize)
     *
     * @param string $accessToken
     *
     * @return int
     */
    private function mcpStatus(string $accessToken): int
    {
        return self::guest()->post('/mcp', ['headers' => ['Authorization' => "Bearer $accessToken", 'Accept' => 'application/json, text/event-stream'],
            'json' => ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => '2025-11-25', 'capabilities' => new \stdClass(), 'clientInfo' => ['name' => self::NAME, 'version' => '1']]]])->getStatusCode();
    }

    /**
     * A refresh token's payload, decrypted (league's encryption, the server's key), or encrypted again: to forge one
     *
     * @param string|array<string, mixed> $token The token to read, or a payload to encrypt
     *
     * @return array<string, mixed>|string
     */
    private static function crypt(string|array $token): array|string
    {
        $crypt = new class {
            use CryptTrait {
                encrypt as public;
                decrypt as public;
            }

            public function __construct()
            {
                $this->setEncryptionKey(Keys::encryptionKey());
            }
        };

        return is_string($token) ? (array) json_decode($crypt->decrypt($token), true) : $crypt->encrypt((string) json_encode($token));
    }

    /**
     * A client without cookies
     *
     * @return Client
     */
    private static function guest(): Client
    {
        return new Client(['base_uri' => 'http://localhost/', 'http_errors' => false, 'allow_redirects' => false]);
    }

    /**
     * The fixtures: their consents and tokens deleted with them
     */
    private static function deleteFixtures(): void
    {
        Env::getDb()->prepare('delete from oauth_client where name like :name')->execute(['name' => self::NAME . '%']);
    }

}
