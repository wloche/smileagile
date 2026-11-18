<?php
/**
 * Class DeactivationTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\AfterClass;
use PHPUnit\Framework\Attributes\BeforeClass;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use Tests\Core\IntegrationTest;

/**
 * Class DeactivationTest
 *
 * An admin deactivates an account: everything already issued to it stops working, at once.
 * - its web session (login cookie): 401 for the API, the login page for the views, a guest on the public pages; the
 *   cookie cleared
 * - its personal access tokens (MCP): 401, and revoked for good
 * - its OAuth consents: their access tokens, refresh tokens and codes refused, and revoked for good
 * Reactivated, the old tokens stay revoked; new ones work. An admin can't deactivate themselves.
 *
 * Fixtures: the users with a `deactivation-test-` email, deleted before and after.
 *
 * @package Tests\IntegrationTests
 */
class DeactivationTest extends IntegrationTest
{
    use McpClientTrait;

    /** The admin: deactivates the account */
    protected ?int $_userId = 1;

    /** @var string Prefix of the fixtures' emails */
    private const PREFIX = 'deactivation-test-';

    /** @var string OAuth client of the fixtures */
    private const CLIENT_ID = 'deactivation-test-client';

    /**
     * Delete the fixtures
     */
    #[BeforeClass]
    #[AfterClass]
    public static function deleteFixtures(): void
    {
        $db = Env::getDb();
        foreach ($db->query("SELECT user_id FROM user WHERE email LIKE '" . self::PREFIX . "%'")->fetchAll(\PDO::FETCH_COLUMN) as $userId) {
            (new \Users\Deletion($db))->delete((new \Users\Mapper($db))->getById($userId));
        }
        $db->exec("DELETE FROM oauth_client WHERE client_id = '" . self::CLIENT_ID . "'");
    }

    /**
     * Deactivated: the session, the personal access token and the OAuth tokens refused; reactivated: only new tokens
     */
    #[Test]
    public function deactivateThenReactivate(): void
    {
        $user = self::createUser('user');
        $jwt = self::jwt($user);

        //--- Active: everything works
        $this->assertEquals(200, self::guest()->get('/api/users/current/tokens', ['headers' => ['Cookie' => 'token=' . $jwt]])->getStatusCode());
        $token = $this->createToken($jwt);
        $this->assertEquals(200, $this->initialize($token)->getStatusCode());
        [$accessToken, $refreshToken] = self::oauthTokens($user->getId());
        $this->assertFalse((new \OAuth\Repositories\AccessTokenRepository(Env::getDb()))->isAccessTokenRevoked($accessToken));
        $this->assertFalse((new \OAuth\Repositories\RefreshTokenRepository(Env::getDb()))->isRefreshTokenRevoked($refreshToken));

        //--- Deactivated by an admin
        $this->assertEquals(201, $this->setActive($user->getId(), false)->getStatusCode());

        //--- The web session: the API 401, the views the login page, the public pages as a guest; the cookie cleared
        $api = self::guest()->get('/api/users/current/tokens', ['headers' => ['Cookie' => 'token=' . $jwt]]);
        $this->assertEquals(401, $api->getStatusCode());
        $this->assertTrue(self::cleared($api), 'The API clears the login cookie');
        $view = self::guest()->get('/views/teams', ['headers' => ['Cookie' => 'token=' . $jwt]]);
        $this->assertEquals(302, $view->getStatusCode());
        $this->assertStringStartsWith('/views/users/auth', $view->getHeaderLine('Location'));
        $this->assertTrue(self::cleared($view), 'The views clear the login cookie');
        $home = self::guest()->get('/', ['headers' => ['Cookie' => 'token=' . $jwt]]);
        $this->assertEquals(200, $home->getStatusCode());
        $this->assertTrue(self::cleared($home), 'A public page clears the login cookie');
        $this->assertStringNotContainsString('/views/users/current', (string) $home->getBody(), 'A guest: no My Profile in the menu');

        //--- The personal access token and the OAuth tokens: refused, and revoked
        $this->assertEquals(401, $this->initialize($token)->getStatusCode());
        $this->assertTrue((new \OAuth\Repositories\AccessTokenRepository(Env::getDb()))->isAccessTokenRevoked($accessToken));
        $this->assertTrue((new \OAuth\Repositories\RefreshTokenRepository(Env::getDb()))->isRefreshTokenRevoked($refreshToken), 'No refresh');
        $this->assertEquals(0, (int) Env::getDb()->query('SELECT COUNT(*) FROM api_token WHERE revoked_on IS NULL AND user_id = ' . $user->getId())->fetchColumn());

        //--- Reactivated: the old tokens stay revoked, a new one works
        $this->assertEquals(201, $this->setActive($user->getId(), true)->getStatusCode());
        $this->assertEquals(401, $this->initialize($token)->getStatusCode(), 'The old token stays revoked');
        $this->assertTrue((new \OAuth\Repositories\AccessTokenRepository(Env::getDb()))->isAccessTokenRevoked($accessToken), 'The OAuth consent too');
        $this->assertEquals(200, $this->initialize($this->createToken($jwt))->getStatusCode(), 'A new token works');
    }

    /**
     * An admin can't deactivate their own account
     */
    #[Test]
    public function notOneself(): void
    {
        $this->assertEquals(422, $this->setActive($this->_userId, false)->getStatusCode());
        $this->assertTrue((new \Users\Mapper(Env::getDb()))->isActive($this->_userId));
    }

    /**
     * PATCH /api/users/{id} /is_active, as the admin
     *
     * @param int $userId
     * @param bool $active
     *
     * @return ResponseInterface
     */
    private function setActive(int $userId, bool $active): ResponseInterface
    {
        return $this->getHttp()->patch('/api/users/' . $userId, [
            'headers'     => ['Content-Type' => 'application/json'],
            'json'        => [['op' => 'replace', 'path' => '/is_active', 'value' => $active ? '1' : '0']],
            'http_errors' => false,
        ]);
    }

    /**
     * A personal access token, created by the user
     *
     * @param string $jwt
     *
     * @return string
     */
    private function createToken(string $jwt): string
    {
        $response = self::guest()->post('/api/users/current/tokens', [
            'headers' => ['Cookie' => 'token=' . $jwt],
            'json'    => ['name' => self::PREFIX . 'token', 'scope' => 'read'],
        ]);
        $this->assertEquals(201, $response->getStatusCode());

        return json_decode((string) $response->getBody(), true)['token'];
    }

    /**
     * MCP initialize with a personal access token
     *
     * @param string $token
     *
     * @return ResponseInterface
     */
    private function initialize(string $token): ResponseInterface
    {
        return $this->mcpPost($token, [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize',
            'params'  => ['protocolVersion' => self::$mcpProtocolVersion, 'capabilities' => new \stdClass(), 'clientInfo' => ['name' => self::PREFIX, 'version' => '0']],
        ]);
    }

    /**
     * An OAuth consent of the user, with an access token and a refresh token
     *
     * @param int $userId
     *
     * @return string[] [access token identifier, refresh token identifier]
     */
    private static function oauthTokens(int $userId): array
    {
        $db = Env::getDb();
        $db->prepare("INSERT IGNORE INTO oauth_client (client_id, name, redirect_uris) VALUES (:id, 'Deactivation test', '[]')")
            ->execute(['id' => self::CLIENT_ID]);
        $consent = (new \ApiTokens\Mapper($db))->consent($userId, self::CLIENT_ID, 'Deactivation test', 'read');

        $access = bin2hex(random_bytes(16));
        $refresh = bin2hex(random_bytes(16));
        $db->prepare('INSERT INTO oauth_access_token (identifier, api_token_id, expires_on) VALUES (:id, :consent, NOW() + INTERVAL 1 HOUR)')
            ->execute(['id' => $access, 'consent' => $consent]);
        $db->prepare('INSERT INTO oauth_refresh_token (identifier, access_token_identifier, api_token_id, expires_on) VALUES (:id, :access, :consent, NOW() + INTERVAL 1 DAY)')
            ->execute(['id' => $refresh, 'access' => $access, 'consent' => $consent]);

        return [$access, $refresh];
    }

    /**
     * An active user with the TEAMS.OWNER role
     *
     * @param string $name
     *
     * @return \Users\Entity
     */
    private static function createUser(string $name): \Users\Entity
    {
        $user = new \Users\Entity([
            'email'              => self::PREFIX . $name . '@example.com',
            'firstname'          => 'Deactivation',
            'lastname'           => $name,
            'is_email_validated' => 1,
            'is_active'          => 1,
        ]);
        $user->computeHash('a password');
        $user = (new \Users\Mapper(Env::getDb()))->save($user);
        Env::getDb()->prepare("INSERT INTO role (user_id, role) VALUES (:id, 'TEAMS.OWNER')")->execute(['id' => $user->getId()]);

        return (new \Users\Mapper(Env::getDb()))->getById($user->getId());
    }

    /**
     * @param \Users\Entity $user
     *
     * @return string The login cookie
     */
    private static function jwt(\Users\Entity $user): string
    {
        return (string) (new \Auth\Jwt(new \GuzzleHttp\Psr7\Request('GET', 'http://localhost/')))->withUser($user);
    }

    /**
     * Does the response clear the login cookie?
     *
     * @param ResponseInterface $response
     *
     * @return bool
     */
    private static function cleared(ResponseInterface $response): bool
    {
        return in_array('token=deleted', array_map(static fn ($cookie) => explode(';', $cookie)[0], $response->getHeader('Set-Cookie')), true);
    }

    /**
     * A client without cookies nor redirects: the cookies are sent explicitly
     *
     * @return Client
     */
    private static function guest(): Client
    {
        return new Client(['base_uri' => 'http://localhost/', 'allow_redirects' => false, 'http_errors' => false]);
    }

}
