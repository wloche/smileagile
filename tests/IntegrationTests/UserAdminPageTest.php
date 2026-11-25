<?php
/**
 * Class UserAdminPageTest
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
use Tests\Core\IntegrationTest;

/**
 * Class UserAdminPageTest
 *
 * An administrator's view of a user (user.html): its header (the domain, how they sign in, their state), its actions
 * confirmed first, the roles saved with the profile as it is, the deletion only once inactive, the way back to the users'
 * page; an administrator's own page is My Profile; a user's page for the users' administrators only
 *
 * Fixtures: users with a `user-admin-page-test-` email, deleted before and after.
 *
 * @package Tests\IntegrationTests
 */
class UserAdminPageTest extends IntegrationTest
{

    /** @var string Prefix of the fixtures */
    private const PREFIX = 'user-admin-page-test-';

    /** @var int A users' administrator */
    private const ADMIN = 1;

    /**
     * Delete the fixtures: the users and their roles
     */
    #[BeforeClass]
    #[AfterClass]
    public static function deleteFixtures(): void
    {
        $db = Env::getDb();
        $db->exec("DELETE r FROM role r JOIN user u USING (user_id) WHERE u.email LIKE '" . self::PREFIX . "%'");
        $db->exec("DELETE FROM user WHERE email LIKE '" . self::PREFIX . "%'");
    }

    /**
     * Active: its header, its actions confirmed, the profile carried hidden by the roles' form, no deletion yet
     */
    #[Test]
    public function anActiveUsersPage(): void
    {
        $user = self::createUser('active', true);
        $page = (string) self::get('/views/users/' . $user->getId(), self::ADMIN)->getBody();

        $this->assertStringContainsString('>acme.example</span>', $page, "A company's domain");
        $this->assertStringContainsString('Email confirmed', $page);
        $this->assertMatchesRegularExpression('/<button id="button-inactivate"[^>]+data-confirm="[^"]+"/', $page, 'Confirmed first');
        $this->assertMatchesRegularExpression('/<button id="button-confirm"[^>]+data-confirm="[^"]+"/', $page, 'Auto-activated: to confirm');
        $this->assertStringNotContainsString('id="button-activate"', $page);

        $this->assertStringContainsString('<input type="hidden" name="firstname" value="Admin page"/>', $page, 'The roles saved with the profile as it is');
        $this->assertStringContainsString('<input type="hidden" name="lastname" value="active"/>', $page);
        $this->assertStringContainsString('<input type="hidden" name="is_sharing_teams_with_peers" value="0"/>', $page, 'An option off sent as 0');
        $this->assertStringContainsString('Their own teams and surveys, and the AI assistants (MCP)', $page, "A role's description");

        $this->assertStringContainsString('id="delete-rule"', $page, 'Active: inactivate first');
        $this->assertStringNotContainsString('id="button-delete"', $page);
        $this->assertStringContainsString('data-relative', $page, 'The last sign-in, relative');
    }

    /**
     * Inactive, its email not confirmed: activate (confirmed), the validation email, the deletion offered
     */
    #[Test]
    public function anInactiveUsersPage(): void
    {
        $user = self::createUser('inactive', false);
        $page = (string) self::get('/views/users/' . $user->getId(), self::ADMIN)->getBody();

        $this->assertStringContainsString('Email not confirmed', $page);
        $this->assertMatchesRegularExpression('/<button id="button-activate"[^>]+data-confirm="[^"]+"/', $page);
        $this->assertStringContainsString('id="button-email-validate"', $page);
        $this->assertMatchesRegularExpression('/<button id="button-delete"[^>]+data-confirm="[^"]+"/', $page, 'Inactive: deletable');
        $this->assertStringContainsString('Never', $page, 'Never signed in');
    }

    /**
     * Back to the users' page as it was left; another address ignored
     */
    #[Test]
    public function backToTheUsersPageAsItWasLeft(): void
    {
        $user = self::createUser('back', true);
        $uri = '/views/users/' . $user->getId() . '?back_url=';

        $page = (string) self::get($uri . urlencode('/views/users?tab=pending&q=acme'), self::ADMIN)->getBody();
        $this->assertStringContainsString('href="/views/users?tab=pending&amp;q=acme" id="back-to-users"', $page);

        $page = (string) self::get($uri . urlencode('https://example.com/'), self::ADMIN)->getBody();
        $this->assertStringContainsString('href="/views/users" id="back-to-users"', $page, 'Not a users\' page: the list');
    }

    /**
     * An administrator's own page: My Profile; a user's page: for the users' administrators only
     */
    #[Test]
    public function theRights(): void
    {
        $own = self::get('/views/users/' . self::ADMIN, self::ADMIN);
        $this->assertEquals(302, $own->getStatusCode());
        $this->assertEquals('/views/users/current', $own->getHeaderLine('Location'));

        $user = self::createUser('rights', true);
        $other = self::createUser('rights-other', true);
        $this->assertNotEquals(200, self::get('/views/users/' . $other->getId(), $user->getId())->getStatusCode(), 'A Scrum Master: not allowed');
    }

    /**
     * A Scrum Master with a company's email, signed in once when active; inactive, its email not confirmed
     *
     * @param string $name
     * @param bool $active
     *
     * @return \Users\Entity
     */
    private static function createUser(string $name, bool $active): \Users\Entity
    {
        $db = Env::getDb();
        $mapper = new \Users\Mapper($db);
        $user = $mapper->save(new \Users\Entity([
            'email' => self::PREFIX . $name . '@acme.example', 'firstname' => 'Admin page', 'lastname' => $name,
        ]));
        if (!$active) {
            return $user;
        }

        return $mapper->updateConnectedOn((new \Users\Activation($db))->autoActivate($user));
    }

    /**
     * A page, signed in as a user
     *
     * @param string $uri
     * @param int $userId
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    private static function get(string $uri, int $userId): \Psr\Http\Message\ResponseInterface
    {
        $user = (new \Users\Mapper(Env::getDb()))->getById($userId);
        $jwt = (string) (new \Auth\Jwt(new \GuzzleHttp\Psr7\Request('GET', 'http://localhost/')))->withUser($user);
        $client = new Client(['base_uri' => 'http://localhost/', 'allow_redirects' => false, 'http_errors' => false]);

        return $client->get($uri, ['headers' => ['Cookie' => 'token=' . $jwt]]);
    }

}
