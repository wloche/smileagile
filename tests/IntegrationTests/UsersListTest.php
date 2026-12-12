<?php
/**
 * Class UsersListTest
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
 * Class UsersListTest
 *
 * The users' administration page (users.html, Users\Listing): the tabs and their counts, the ones awaiting an
 * activation first, a row's actions (activating needs a confirmed email and a role), the search, the address keeping
 * the tab and the search, for the users' administrators only
 *
 * Fixtures: a user per state, a `users-list-test-` email (`acme-list.example`), deleted before and after; the counts
 * under a search on them.
 *
 * @package Tests\IntegrationTests
 */
class UsersListTest extends IntegrationTest
{

    /** @var string Prefix of the fixtures */
    private const PREFIX = 'users-list-test-';

    /** @var int A users' administrator */
    private const ADMIN = 1;

    /** @var array<string, int> The fixtures' ids, by state */
    private static array $ids = [];

    /**
     * Delete the fixtures: the users and their roles
     */
    #[AfterClass]
    public static function deleteFixtures(): void
    {
        $db = Env::getDb();
        $db->exec("DELETE r FROM role r JOIN user u USING (user_id) WHERE u.email LIKE '" . self::PREFIX . "%'");
        $db->exec("DELETE FROM user WHERE email LIKE '" . self::PREFIX . "%'");
    }

    /**
     * A user per state: awaiting activation (with and without a role), to confirm, active, its email not confirmed,
     * deactivated
     */
    #[BeforeClass]
    public static function createFixtures(): void
    {
        self::deleteFixtures();
        $db = Env::getDb();
        $states = [
            //--- name => [email validated, active, validated_on, a role, auto-activated]
            'pending-old'   => [1, 0, null, true, false],
            'pending-norole' => [1, 0, null, false, false],
            'to-confirm'    => [1, 1, 'NOW()', true, true],
            'to-confirm-new' => [1, 1, 'NOW()', true, true],
            'active'        => [1, 1, 'NOW()', true, false],
            'unconfirmed'   => [0, 0, null, false, false],
            'deactivated'   => [1, 0, 'NOW()', true, false],
        ];
        $day = 0;
        foreach ($states as $name => [$validated, $active, $validatedOn, $role, $auto]) {
            $user = (new \Users\Mapper($db))->save(new \Users\Entity([
                'email' => self::PREFIX . $name . '@acme-list.example', 'firstname' => 'List', 'lastname' => $name,
                'middlename' => $name === 'active' ? 'Middlelisted' : '',
            ]));
            self::$ids[$name] = $user->getId();
            //--- In this order, a day apart: the last one the newest
            $db->exec(sprintf(
                'UPDATE user SET is_email_validated = %d, is_active = %d, validated_on = %s, auto_activated_on = %s,
                    created_on = NOW() - INTERVAL %d DAY WHERE user_id = %d',
                $validated, $active, $validatedOn ?? 'NULL', $auto ? 'NOW()' : 'NULL', 10 - $day++, $user->getId()
            ));
            if ($role) {
                $db->prepare('INSERT INTO role (user_id, role) VALUES (?, ?)')->execute([$user->getId(), \Auth\Acl::ROLE_TEAMS_OWNER]);
            }
        }
    }

    /**
     * The tabs' counts under the search; the pending ones first, the newest first; activating needs a role
     */
    #[Test]
    public function thePendingOnesFirst(): void
    {
        $page = self::page('?q=' . self::PREFIX);

        $this->assertSame(['pending' => 2, 'to-confirm' => 2, 'active' => 1, 'inactive' => 2], self::counts($page));
        $this->assertStringContainsString('<li class="is-active" data-tab="pending">', $page, 'Some pending: their tab first');
        $this->assertSame([self::$ids['pending-norole'], self::$ids['pending-old']], self::rows($page), 'The newest first');

        $old = self::row($page, 'pending-old');
        $this->assertMatchesRegularExpression('/data-path="\/is_active" data-value="1" data-confirm="[^"]+" data-confirm-title="Activate the account" data-confirm-item="[^"]+">/', $old, 'Activate, confirmed first (its title, its user)');
        $noRole = self::row($page, 'pending-norole');
        $this->assertMatchesRegularExpression('/data-value="1" data-confirm="[^"]+" data-confirm-title="[^"]+" data-confirm-item="[^"]+" disabled title="/', $noRole, 'No role: disabled');
        $this->assertStringContainsString('No role', $noRole);
    }

    /**
     * Each tab's rows and actions
     */
    #[Test]
    public function theTabs(): void
    {
        $toConfirm = self::page('?tab=to-confirm&q=' . self::PREFIX);
        $this->assertSame([self::$ids['to-confirm-new'], self::$ids['to-confirm']], self::rows($toConfirm), 'The newest first');
        $this->assertStringContainsString('data-path="/confirmed" data-value="1"', $toConfirm);
        $this->assertStringContainsString('data-path="/is_active" data-value="0"', $toConfirm, 'Active: inactivate');

        $active = self::page('?tab=active&q=' . self::PREFIX);
        $this->assertSame([self::$ids['active']], self::rows($active));
        $this->assertStringNotContainsString('data-path="/confirmed"', $active);

        $inactive = self::page('?tab=inactive&q=' . self::PREFIX);
        $this->assertEqualsCanonicalizing([self::$ids['unconfirmed'], self::$ids['deactivated']], self::rows($inactive));
        $this->assertStringNotContainsString('data-value="1"', self::row($inactive, 'unconfirmed'), 'Its email not confirmed: no Activate');
        $this->assertStringContainsString('Email not confirmed', self::row($inactive, 'unconfirmed'));
        $this->assertStringContainsString('data-path="/is_active" data-value="1"', self::row($inactive, 'deactivated'));
    }

    /**
     * The search: a name, an email's domain; the address keeps the tab and the search, so does a user's page's way back
     */
    #[Test]
    public function theSearchAndTheAddress(): void
    {
        $this->assertSame(['pending' => 2, 'to-confirm' => 2, 'active' => 1, 'inactive' => 2], self::counts(self::page('?q=ACME-LIST.example')), 'A domain, case insensitive');
        $this->assertSame(['pending' => 0, 'to-confirm' => 0, 'active' => 0, 'inactive' => 1], self::counts(self::page('?q=' . self::PREFIX . 'deactivated')));

        $page = self::page('?tab=inactive&q=' . self::PREFIX . 'deactivated');
        $this->assertStringContainsString('href="/views/users?tab=active&amp;q=' . self::PREFIX . 'deactivated"', $page, 'The tabs keep the search');
        $this->assertStringContainsString('<input type="hidden" name="tab" value="inactive"/>', $page, 'The search keeps the tab');
        $this->assertStringContainsString('/views/users/' . self::$ids['deactivated'] . '?back_url=' . rawurlencode('/views/users?tab=inactive&q=' . self::PREFIX . 'deactivated'), $page, "The way back");

        //--- A middle name: shown on its card, so a match by it is seen
        $byMiddle = self::page('?tab=active&q=middlelisted');
        $this->assertSame([self::$ids['active']], self::rows($byMiddle));
        $this->assertStringContainsString('>List Middlelisted active</a>', self::row($byMiddle, 'active'), 'The full name shown');
        $this->assertStringContainsString('>List pending-old</a>', self::row(self::page('?q=' . self::PREFIX), 'pending-old'), 'No middle name: no gap');

        $none = self::page('?q=' . self::PREFIX . 'nobody');
        $this->assertStringContainsString('id="users-empty"', $none);
    }

    /**
     * For the users' administrators only
     */
    #[Test]
    public function forTheUsersAdministratorsOnly(): void
    {
        $this->assertNotEquals(200, self::get('/views/users', self::$ids['active'])->getStatusCode());
    }

    /**
     * The users' page, as the administrator
     *
     * @param string $query
     *
     * @return string
     */
    private static function page(string $query): string
    {
        $response = self::get('/views/users' . $query, self::ADMIN);
        self::assertEquals(200, $response->getStatusCode(), $query);

        return (string) $response->getBody();
    }

    /**
     * @param string $page
     *
     * @return array<string, int> Each tab's count
     */
    private static function counts(string $page): array
    {
        preg_match_all('/data-tab="([a-z-]+)">\s*<a [^>]+>\s*[^<]*<span class="tag is-rounded[^"]*">(\d+)</', $page, $matches);

        return array_map('intval', array_combine($matches[1], $matches[2]));
    }

    /**
     * @param string $page
     *
     * @return list<int> The rows' users, in order
     */
    private static function rows(string $page): array
    {
        preg_match_all('/data-user-id="(\d+)"/', $page, $matches);

        return array_map('intval', $matches[1]);
    }

    /**
     * @param string $page
     * @param string $name A fixture's
     *
     * @return string Its row
     */
    private static function row(string $page, string $name): string
    {
        $start = strpos($page, 'data-user-id="' . self::$ids[$name] . '"');
        self::assertNotFalse($start, $name);

        return substr($page, $start, (int) strpos($page, '</article>', $start) - $start);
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
