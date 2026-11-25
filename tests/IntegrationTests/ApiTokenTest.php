<?php
/**
 * Class ApiTokenTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Auth\McpAccessTokenMiddleware;
use Core\Env;
use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use Psr\Http\Message\ResponseInterface;
use Tests\Core\IntegrationTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class ApiTokenTest
 *
 * Personal access tokens: the API to manage them, and the authentication of the MCP server (/mcp) with them.
 *
 * @package Tests\IntegrationTests
 */
class ApiTokenTest extends IntegrationTest
{

    /** User Id to be used for the tests */
    protected ?int $userId = 1;

    /** @var int Another user */
    private const USER_2 = 2;

    /** @var string Tokens of the logged in user */
    private const URI = '/api/users/current/tokens';

    /** @var string MCP protocol version of the tests */
    private const MCP_PROTOCOL_VERSION = '2025-11-25';

    /**
     * Test POST /users/current/tokens: the token value is in the response, and only there
     *
     * @return array The created token, with its value
     */
    #[Test]
    public function createToken(): array
    {
        $token = $this->createOneToken('ApiTokenTest');

        $this->assertStringStartsWith(\ApiTokens\Entity::PREFIX, $token['token']);
        $this->assertEquals('read', $token['scope'], 'read by default');
        $this->assertEquals('active', $token['status']);
        $this->assertStringStartsWith($token['token_prefix'], $token['token']);
        $this->assertArrayNotHasKey('token_hash', $token);

        return $token;
    }

    /**
     * Invalid bodies
     *
     * @return array
     */
    public static function invalidTokensProvider(): array
    {
        return [
            'no name'           => [[]],
            'empty name'        => [['name' => '  ']],
            'name too long'     => [['name' => str_repeat('x', 101)]],
            'a list as name'    => [['name' => ['x']]],
            'unknown scope'     => [['name' => 'x', 'scope' => 'admin']],
            'expires in 0 day'  => [['name' => 'x', 'expires_in_days' => 0]],
            'expires in 1 year+' => [['name' => 'x', 'expires_in_days' => 366]],
            'expires not an int' => [['name' => 'x', 'expires_in_days' => '90']],
        ];
    }

    /**
     * Test POST /users/current/tokens: invalid bodies are refused
     *
     * @param array $body
     */
    #[Test]
    #[DataProvider('invalidTokensProvider')]
    public function createInvalidToken(array $body): void
    {
        try {
            $this->getHttp()->post(self::URI, ['json' => $body]);
            $this->fail('Expected a 400');
        } catch (ClientException $e) {
            $this->assertEquals(StatusCodeInterface::STATUS_BAD_REQUEST, $e->getCode());
        }
    }

    /**
     * Test GET /users/current/tokens: the token is listed, never its value
     *
     * @param array $token
     */
    #[Test]
    #[Depends('createToken')]
    public function listTokens(array $token): void
    {
        $response = $this->getHttp()->get(self::URI);
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());

        $tokens = json_decode((string) $response->getBody(), true);
        $listed = array_values(array_filter($tokens, static fn (array $t): bool => $t['api_token_id'] === $token['api_token_id']));
        $this->assertCount(1, $listed);
        $this->assertArrayNotHasKey('token', $listed[0], 'The value is only sent on creation');
        $this->assertArrayNotHasKey('token_hash', $listed[0]);
        $this->assertStringNotContainsString($token['token'], (string) $response->getBody());
    }

    /**
     * Only the SHA-256 hash of the token is stored
     *
     * @param array $token
     */
    #[Test]
    #[Depends('createToken')]
    public function onlyTheHashIsStored(array $token): void
    {
        $stmt = Env::getDb()->prepare('select * from api_token where api_token_id = :id');
        $stmt->execute(['id' => $token['api_token_id']]);
        $row = $stmt->fetch();

        $this->assertEquals(hash('sha256', $token['token']), $row['token_hash']);
        foreach ($row as $column => $value) {
            $this->assertNotEquals($token['token'], $value, "The token is stored in '$column'");
        }
    }

    /**
     * /mcp with the token: the user's own teams only, and last_used_on is updated
     *
     * @param array $token
     */
    #[Test]
    #[Depends('createToken')]
    public function mcpWithToken(array $token): void
    {
        $teamIds = $this->callListTeams($token['token']);

        //--- What the token owner can read: their own teams, or all of them for a TEAMS.ADMIN (as list_teams says)
        $db = Env::getDb();
        if ((new \Roles\Mapper($db))->getByUserId($this->userId)->has(\Auth\Acl::ROLE_TEAMS_ADMIN)) {
            $expected = array_map('intval', $db->query('select team_id from team')->fetchAll(\PDO::FETCH_COLUMN));
        } else {
            $expected = [];
            try {
                foreach ((new \Teams\Mapper($db))->getByUserId($this->userId) as $team) {
                    $expected[] = $team->getId();
                }
            } catch (\Core\Exception\NotFound $e) {
            }
        }
        sort($teamIds);
        sort($expected);
        $this->assertEquals($expected, $teamIds, 'Only the teams the token owner can read');

        $stmt = Env::getDb()->prepare('select last_used_on from api_token where api_token_id = :id');
        $stmt->execute(['id' => $token['api_token_id']]);
        $this->assertNotNull($stmt->fetchColumn(), 'last_used_on should be updated');
    }

    /**
     * /mcp refuses anything but a valid personal access token
     */
    #[Test]
    public function mcpWithoutValidToken(): void
    {
        //--- No token
        $this->assertEquals(StatusCodeInterface::STATUS_UNAUTHORIZED, $this->mcp(null, $this->initializeMessage())->getStatusCode());

        //--- Unknown token
        $response = $this->mcp(\ApiTokens\Entity::PREFIX . str_repeat('x', 40), $this->initializeMessage());
        $this->assertEquals(StatusCodeInterface::STATUS_UNAUTHORIZED, $response->getStatusCode());

        //--- The login JWT, as a Bearer token or as the cookie
        $jwt = $this->loginJwt($this->userId);
        $this->assertEquals(StatusCodeInterface::STATUS_UNAUTHORIZED, $this->mcp($jwt, $this->initializeMessage())->getStatusCode());

        $response = $this->client()->post('/mcp', [
            'headers' => $this->mcpHeaders() + ['Cookie' => 'token=' . $jwt],
            'body'    => json_encode($this->initializeMessage()),
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_UNAUTHORIZED, $response->getStatusCode());
    }

    /**
     * /mcp refuses an expired token
     */
    #[Test]
    public function mcpWithExpiredToken(): void
    {
        $token = $this->createOneToken('ApiTokenTest expired');
        Env::getDb()->prepare('update api_token set expires_on = NOW() - INTERVAL 1 MINUTE where api_token_id = :id')
            ->execute(['id' => $token['api_token_id']]);

        $this->assertEquals(StatusCodeInterface::STATUS_UNAUTHORIZED, $this->mcp($token['token'], $this->initializeMessage())->getStatusCode());

        $listed = $this->getHttp()->get(self::URI);
        $statuses = array_column(json_decode((string) $listed->getBody(), true), 'status', 'api_token_id');
        $this->assertEquals('expired', $statuses[$token['api_token_id']]);

        //--- Revoked: not left as "expired recently" in the user's My Profile (its notice)
        $this->getHttp()->delete(self::URI . '/' . $token['api_token_id']);
    }

    /**
     * /mcp limits the requests per token and per minute: under the limit, unchanged
     */
    #[Test]
    public function mcpRateLimitUnder(): void
    {
        $token = $this->createOneToken('ApiTokenTest rate limit under');
        try {
            self::setRateWindow($token['api_token_id'], 0, McpAccessTokenMiddleware::RATE_LIMIT_PER_MINUTE - 1);

            $response = $this->mcp($token['token'], $this->initializeMessage());
            $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());
            $this->assertArrayHasKey('result', self::jsonRpc($response), 'The last request of the window');
        } finally {
            $this->getHttp()->delete(self::URI . '/' . $token['api_token_id']);
        }
    }

    /**
     * Over the limit: a JSON-RPC error for the request (HTTP 200), what happened and when to retry; a notification or a
     * batch, a 429
     */
    #[Test]
    public function mcpRateLimitOver(): void
    {
        $token = $this->createOneToken('ApiTokenTest rate limit over');
        try {
            self::setRateWindow($token['api_token_id'], 20, McpAccessTokenMiddleware::RATE_LIMIT_PER_MINUTE);

            $response = $this->mcp($token['token'], $this->initializeMessage());
            $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());
            $retryAfter = (int) $response->getHeaderLine('Retry-After');
            $this->assertGreaterThanOrEqual(39, $retryAfter, 'The window started 20 seconds ago');
            $this->assertLessThanOrEqual(40, $retryAfter);
            $error = self::jsonRpc($response);
            $this->assertSame(1, $error['id']);
            $this->assertSame(-32000, $error['error']['code']);
            $this->assertSame(
                sprintf('Rate limit reached: %d requests a minute per access (a personal access token or an OAuth connection). Retry in %d seconds.', McpAccessTokenMiddleware::RATE_LIMIT_PER_MINUTE, $retryAfter),
                $error['error']['message']
            );
            $this->assertSame(['retry_after' => $retryAfter], $error['error']['data']);

            $notification = $this->mcp($token['token'], ['jsonrpc' => '2.0', 'method' => 'notifications/initialized']);
            $this->assertEquals(StatusCodeInterface::STATUS_TOO_MANY_REQUESTS, $notification->getStatusCode());
            $this->assertArrayNotHasKey('id', self::jsonRpc($notification), 'No request to answer');
            $this->assertStringContainsString('Rate limit reached', self::jsonRpc($notification)['error']['message']);
            $this->assertNotEmpty($notification->getHeaderLine('Retry-After'));

            //--- A batch (MCP dropped them): no request to answer, as a notification
            $batch = $this->mcp($token['token'], [
                ['jsonrpc' => '2.0', 'id' => 'a', 'method' => 'tools/list'],
                ['jsonrpc' => '2.0', 'id' => 7, 'method' => 'ping'],
            ]);
            $this->assertEquals(StatusCodeInterface::STATUS_TOO_MANY_REQUESTS, $batch->getStatusCode());
            $this->assertArrayNotHasKey('id', self::jsonRpc($batch));
            $this->assertNotEmpty($batch->getHeaderLine('Retry-After'));
        } finally {
            $this->getHttp()->delete(self::URI . '/' . $token['api_token_id']);
        }
    }

    /**
     * A session belongs to the access that opened it: another access of the same user gets a 404 on it (the client then
     * opens its own); its own access goes on
     */
    #[Test]
    public function mcpSessionBoundToItsAccess(): void
    {
        $token = $this->createOneToken('ApiTokenTest session owner');
        $other = $this->createOneToken('ApiTokenTest session other');
        try {
            $sessionId = $this->mcp($token['token'], $this->initializeMessage())->getHeaderLine('Mcp-Session-Id');
            $this->assertNotEmpty($sessionId);
            $ping = ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'ping'];

            $this->assertEquals(StatusCodeInterface::STATUS_NOT_FOUND, $this->mcp($other['token'], $ping, $sessionId)->getStatusCode(), 'Another access');
            $this->assertEquals(StatusCodeInterface::STATUS_OK, $this->mcp($token['token'], $ping, $sessionId)->getStatusCode(), 'Its access');
        } finally {
            $this->getHttp()->delete(self::URI . '/' . $token['api_token_id']);
            $this->getHttp()->delete(self::URI . '/' . $other['api_token_id']);
        }
    }

    /**
     * A batch is refused (MCP dropped them in 2025-06-18): -32600, HTTP 400
     */
    #[Test]
    public function mcpBatchRefused(): void
    {
        $token = $this->createOneToken('ApiTokenTest batch');
        try {
            $response = $this->mcp($token['token'], [
                ['jsonrpc' => '2.0', 'id' => 'a', 'method' => 'ping'],
                ['jsonrpc' => '2.0', 'id' => 'b', 'method' => 'ping'],
            ]);
            $this->assertEquals(StatusCodeInterface::STATUS_BAD_REQUEST, $response->getStatusCode());
            $this->assertSame(-32600, self::jsonRpc($response)['error']['code']);
        } finally {
            $this->getHttp()->delete(self::URI . '/' . $token['api_token_id']);
        }
    }

    /**
     * The window passed: accepted again, counted from 1
     */
    #[Test]
    public function mcpRateLimitWindowPassed(): void
    {
        $token = $this->createOneToken('ApiTokenTest rate limit window passed');
        try {
            self::setRateWindow($token['api_token_id'], 61, McpAccessTokenMiddleware::RATE_LIMIT_PER_MINUTE + 5);

            $response = $this->mcp($token['token'], $this->initializeMessage());
            $this->assertArrayHasKey('result', self::jsonRpc($response));
            $stmt = Env::getDb()->prepare('select rate_window_count from api_token where api_token_id = :id');
            $stmt->execute(['id' => $token['api_token_id']]);
            $this->assertEquals(1, $stmt->fetchColumn(), 'A new window');
        } finally {
            $this->getHttp()->delete(self::URI . '/' . $token['api_token_id']);
        }
    }

    /**
     * Another user can't revoke the token, nor see it
     *
     * @param array $token
     */
    #[Test]
    #[Depends('createToken')]
    public function revokeTokenOfAnotherUser(array $token): void
    {
        $this->userId = self::USER_2;

        try {
            $this->getHttp()->delete(self::URI . '/' . $token['api_token_id']);
            $this->fail('Expected a 404');
        } catch (ClientException $e) {
            $this->assertEquals(StatusCodeInterface::STATUS_NOT_FOUND, $e->getCode());
        }

        $ids = array_column(json_decode((string) $this->getHttp()->get(self::URI)->getBody(), true), 'api_token_id');
        $this->assertNotContains($token['api_token_id'], $ids);
    }

    /**
     * Test DELETE /users/current/tokens/{id}: then refused by /mcp, and can't be revoked twice
     *
     * @param array $token
     */
    #[Test]
    #[Depends('createToken')]
    public function revokeToken(array $token): void
    {
        $response = $this->getHttp()->delete(self::URI . '/' . $token['api_token_id']);
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());

        $this->assertEquals(StatusCodeInterface::STATUS_UNAUTHORIZED, $this->mcp($token['token'], $this->initializeMessage())->getStatusCode());

        try {
            $this->getHttp()->delete(self::URI . '/' . $token['api_token_id']);
            $this->fail('Expected a 404');
        } catch (ClientException $e) {
            $this->assertEquals(StatusCodeInterface::STATUS_NOT_FOUND, $e->getCode());
        }
    }

    /**
     * Test POST /users/current/tokens/{id}/renew, an active token: a new one, its name and access, its value shown once;
     * the old one revoked (refused by /mcp), the new one usable
     */
    #[Test]
    public function renewToken(): void
    {
        $old = json_decode((string) $this->getHttp()->post(self::URI, ['json' => ['name' => 'ApiTokenTest renew', 'scope' => 'write', 'expires_in_days' => 3]])->getBody(), true);

        $response = $this->getHttp()->post(self::URI . '/' . $old['api_token_id'] . '/renew');
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
        $this->assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));
        $new = json_decode((string) $response->getBody(), true);

        $this->assertNotEquals($old['api_token_id'], $new['api_token_id']);
        $this->assertStringStartsWith(\ApiTokens\Entity::PREFIX, $new['token'], 'Its value, once');
        $this->assertSame(['ApiTokenTest renew', 'write', 'active'], [$new['name'], $new['scope'], $new['status']]);
        $this->assertGreaterThan(strtotime('+89 days'), strtotime($new['expires_on'] . ' UTC'), 'The default expiration, not the old one\'s');

        $statuses = array_column(json_decode((string) $this->getHttp()->get(self::URI)->getBody(), true), 'status', 'api_token_id');
        $this->assertEquals('revoked', $statuses[$old['api_token_id']]);
        $this->assertEquals(StatusCodeInterface::STATUS_UNAUTHORIZED, $this->mcp($old['token'], $this->initializeMessage())->getStatusCode());
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $this->mcp($new['token'], $this->initializeMessage())->getStatusCode());

        $this->getHttp()->delete(self::URI . '/' . $new['api_token_id']);
    }

    /**
     * An expired token renewed: the old one revoked too (renewed, it no longer needs attention)
     */
    #[Test]
    public function renewExpiredToken(): void
    {
        $old = $this->createOneToken('ApiTokenTest renew expired');
        Env::getDb()->prepare('update api_token set expires_on = NOW() - INTERVAL 2 DAY where api_token_id = :id')
            ->execute(['id' => $old['api_token_id']]);

        $response = $this->getHttp()->post(self::URI . '/' . $old['api_token_id'] . '/renew');
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
        $new = json_decode((string) $response->getBody(), true);

        $statuses = array_column(json_decode((string) $this->getHttp()->get(self::URI)->getBody(), true), 'status', 'api_token_id');
        $this->assertEquals('revoked', $statuses[$old['api_token_id']], 'No longer "expired": its notice gone');
        $this->assertEquals('active', $statuses[$new['api_token_id']]);

        $this->getHttp()->delete(self::URI . '/' . $new['api_token_id']);
    }

    /**
     * Refused: another user's token (404, as the revoke), a revoked one, an OAuth connection (422: reconnected from its
     * assistant)
     */
    #[Test]
    public function renewRefused(): void
    {
        $client = $this->client();
        $other = ['headers' => ['Cookie' => 'token=' . $this->loginJwt(self::USER_2)]];

        $token = $this->createOneToken('ApiTokenTest renew refused');
        $this->assertEquals(StatusCodeInterface::STATUS_NOT_FOUND, $client->post(self::URI . '/' . $token['api_token_id'] . '/renew', $other)->getStatusCode(), "Another user's");

        $this->getHttp()->delete(self::URI . '/' . $token['api_token_id']);
        $own = ['headers' => ['Cookie' => 'token=' . $this->loginJwt((int) $this->userId)]];
        $this->assertEquals(StatusCodeInterface::STATUS_UNPROCESSABLE_ENTITY, $client->post(self::URI . '/' . $token['api_token_id'] . '/renew', $own)->getStatusCode(), 'Revoked');

        //--- An OAuth connection: no token to copy
        $db = Env::getDb();
        $clientId = 'apitokentest-renew-' . bin2hex(random_bytes(4));
        $db->prepare('insert into oauth_client (client_id, name, redirect_uris, created_ip) values (?, ?, ?, ?)')
            ->execute([$clientId, 'ApiTokenTest', '["https://example.test/cb"]', '127.0.0.1']);
        try {
            $consent = (new \ApiTokens\Mapper($db))->consent((int) $this->userId, $clientId, 'ApiTokenTest OAuth', 'read');
            $this->assertEquals(StatusCodeInterface::STATUS_UNPROCESSABLE_ENTITY, $client->post(self::URI . '/' . $consent . '/renew', $own)->getStatusCode(), 'OAuth');
        } finally {
            $db->prepare('delete from api_token where oauth_client_id = ?')->execute([$clientId]);
            $db->prepare('delete from oauth_client where client_id = ?')->execute([$clientId]);
        }
    }

    /**
     * The active tokens' limit: an expired token renewed while the limit is reached, refused (422), nothing changed
     * (the transaction rolled back: the old one not revoked)
     */
    #[Test]
    public function renewOverTheLimit(): void
    {
        $expired = $this->createOneToken('ApiTokenTest renew limit expired');
        Env::getDb()->prepare('update api_token set expires_on = NOW() - INTERVAL 1 DAY where api_token_id = :id')
            ->execute(['id' => $expired['api_token_id']]);

        $created = [];
        $mapper = new \ApiTokens\Mapper(Env::getDb());
        try {
            while ($mapper->countActiveByUserId((int) $this->userId) < \ApiTokens\ApiController::MAX_ACTIVE_TOKENS) {
                $created[] = $this->createOneToken('ApiTokenTest renew limit ' . count($created))['api_token_id'];
            }

            $own = ['headers' => ['Cookie' => 'token=' . $this->loginJwt((int) $this->userId)]];
            $response = $this->client()->post(self::URI . '/' . $expired['api_token_id'] . '/renew', $own);
            $this->assertEquals(StatusCodeInterface::STATUS_UNPROCESSABLE_ENTITY, $response->getStatusCode());

            $statuses = array_column(json_decode((string) $this->getHttp()->get(self::URI)->getBody(), true), 'status', 'api_token_id');
            $this->assertEquals('expired', $statuses[$expired['api_token_id']], 'Rolled back: not revoked');
        } finally {
            //--- Revoked, the expired one too: not left as "expired recently" in the user's My Profile (its notice)
            foreach ([...$created, $expired['api_token_id']] as $id) {
                $this->getHttp()->delete(self::URI . '/' . $id);
            }
        }
    }

    /**
     * Create a token for the current user
     *
     * @param string $name
     *
     * @return array
     */
    private function createOneToken(string $name): array
    {
        $response = $this->getHttp()->post(self::URI, ['json' => ['name' => $name]]);
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
        $this->assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));

        return json_decode((string) $response->getBody(), true);
    }

    /**
     * initialize, initialized, then tools/call list_teams
     *
     * @param string $token
     *
     * @return int[] Team IDs
     */
    private function callListTeams(string $token): array
    {
        $response = $this->mcp($token, $this->initializeMessage());
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());
        $sessionId = $response->getHeaderLine('Mcp-Session-Id');
        $this->assertNotEmpty($sessionId);

        $this->mcp($token, ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'], $sessionId);

        $response = $this->mcp($token, [
            'jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/call',
            'params'  => ['name' => 'list_teams', 'arguments' => new \stdClass()],
        ], $sessionId);
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());

        $result = json_decode((string) $response->getBody(), true)['result'];
        $this->assertFalse($result['isError']);

        return array_column(json_decode($result['content'][0]['text'], true), 'team_id');
    }

    /**
     * POST /mcp, without the login cookie
     *
     * @param string|null $token
     * @param array $message JSON-RPC message
     * @param string|null $sessionId
     *
     * @return ResponseInterface
     */
    private function mcp(?string $token, array $message, ?string $sessionId = null): ResponseInterface
    {
        $headers = $this->mcpHeaders();
        if ($token !== null) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }
        if ($sessionId !== null) {
            $headers['Mcp-Session-Id'] = $sessionId;
            $headers['Mcp-Protocol-Version'] = self::MCP_PROTOCOL_VERSION;
        }

        return $this->client()->post('/mcp', ['headers' => $headers, 'body' => json_encode($message)]);
    }

    /**
     * The token's rate window: started some seconds ago, its requests counted
     *
     * @param int $apiTokenId
     * @param int $secondsAgo
     * @param int $count
     */
    private static function setRateWindow(int $apiTokenId, int $secondsAgo, int $count): void
    {
        Env::getDb()->prepare('update api_token set rate_window_start = NOW() - INTERVAL :ago SECOND, rate_window_count = :count where api_token_id = :id')
            ->execute(['id' => $apiTokenId, 'ago' => $secondsAgo, 'count' => $count]);
    }

    /**
     * A JSON-RPC response's body, sent as JSON or as an SSE event
     *
     * @param ResponseInterface $response
     *
     * @return array
     */
    private static function jsonRpc(ResponseInterface $response): array
    {
        $body = (string) $response->getBody();
        if (preg_match('/^data: (.+)$/m', $body, $matches)) {
            $body = $matches[1];
        }

        return json_decode($body, true);
    }

    /**
     * @return array
     */
    private function mcpHeaders(): array
    {
        return ['Accept' => 'application/json, text/event-stream', 'Content-Type' => 'application/json'];
    }

    /**
     * @return array
     */
    private function initializeMessage(): array
    {
        return [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize',
            'params'  => [
                'protocolVersion' => self::MCP_PROTOCOL_VERSION,
                'capabilities'    => new \stdClass(),
                'clientInfo'      => ['name' => 'ApiTokenTest', 'version' => '0'],
            ],
        ];
    }

    /**
     * HTTP client without the login cookie, nor exceptions on 4xx
     *
     * @return Client
     */
    private function client(): Client
    {
        return new Client(['base_uri' => 'http://localhost/', 'http_errors' => false, 'allow_redirects' => false]);
    }

    /**
     * A login JWT, as Auth\Jwt builds it for the login
     *
     * @param int $userId
     *
     * @return string
     */
    private function loginJwt(int $userId): string
    {
        $user = (new \Users\Mapper(Env::getDb()))->getById($userId);
        $request = (new \Slim\Psr7\Factory\ServerRequestFactory())->createServerRequest('POST', 'http://localhost/api/users/auth');

        return (string) (new \Auth\Jwt($request))->withUser($user);
    }

}
