<?php
/**
 * Class MyProfileTest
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
 * Class MyProfileTest
 *
 * My Profile on its own page (user.profile.html): its sections, in order, the anchors other pages link to kept, none of
 * an administrator's controls; the unused sharing option hidden, its value kept; an administrator's view of a user on
 * user.html, without My Profile's sections
 *
 * Fixtures: a Scrum Master with a `my-profile-test-` email, deleted before and after.
 *
 * @package Tests\IntegrationTests
 */
class MyProfileTest extends IntegrationTest
{

    /** @var string Prefix of the fixtures */
    private const PREFIX = 'my-profile-test-';

    /** @var int A users' administrator */
    private const ADMIN = 1;

    /**
     * Delete the fixtures: the user and its roles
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
     * Its sections in order, the anchors kept; no roles, no activation, no email to change
     */
    #[Test]
    public function myProfileHasItsSections(): void
    {
        $user = self::createUser('sections');
        $page = self::page('/views/users/current', $user->getId());

        $positions = [];
        foreach (['profile', 'sharing', 'connected-accounts', 'api-tokens', 'owned', 'delete-account'] as $id) {
            $positions[$id] = strpos($page, 'id="' . $id . '"');
            $this->assertNotFalse($positions[$id], "Section #$id");
        }
        $sorted = $positions;
        asort($sorted);
        $this->assertSame(array_keys($positions), array_keys($sorted), 'In order');
        $this->assertSame(1, substr_count($page, '<h1'), 'One title: its own');

        foreach (['name="roles[]"', 'id="button-activate"', 'id="button-delete"', 'name="email"'] as $control) {
            $this->assertStringNotContainsString($control, $page, "An administrator's: $control");
        }
        $this->assertStringContainsString('class="button is-primary user-submit"', $page, 'Saved as before (user.js)');
        $this->assertStringContainsString('data-relative', $page, 'The last sign-in, relative');

        //--- The AI assistants' tokens: the active ones by default, the inactive ones in a second tab (user.api-tokens.js)
        $this->assertStringContainsString('<div class="tabs is-hidden" id="api-tokens-tabs" data-selected="active">', $page);
        $this->assertMatchesRegularExpression('/data-tab-active="[^"]*%s[^"]*"/', $page, 'Its count in its label');
        $this->assertStringContainsString('id="api-tokens-tab-empty"', $page);
    }

    /**
     * The peers' option, its domain said; the unused one not a checkbox, its value kept for the saving (PUT)
     */
    #[Test]
    public function theUnusedSharingOptionIsHiddenItsValueKept(): void
    {
        $user = self::createUser('sharing');
        $page = self::page('/views/users/current', $user->getId());
        $this->assertStringContainsString('name="is_sharing_teams_with_peers" type="checkbox"', $page);
        $this->assertStringContainsString('@acme.example', $page, 'The colleagues: its domain');
        $this->assertStringContainsString('<input type="hidden" name="is_sharing_teams_across_org" value="0"/>', $page, 'Unused, off: sent off');

        Env::getDb()->prepare('UPDATE user SET is_sharing_teams_across_org = 1 WHERE user_id = ?')->execute([$user->getId()]);
        $page = self::page('/views/users/current', $user->getId());
        $this->assertStringContainsString('<input type="hidden" name="is_sharing_teams_across_org" value="1"/>', $page, 'On: kept');
        $this->assertStringNotContainsString('name="is_sharing_teams_across_org" type="checkbox"', $page);
    }

    /**
     * The profile's PUT, as My Profile sends it: complete, an option off as "0" (user.js), on as "1"
     */
    #[Test]
    public function anOptionOffIsSentAsZero(): void
    {
        $user = self::createUser('put');
        $body = ['firstname' => 'Profile', 'middlename' => '', 'lastname' => 'put', 'language' => 'en-US', 'is_sharing_teams_across_org' => '0'];
        $mapper = new \Users\Mapper(Env::getDb());

        foreach (['1' => 1, '0' => 0] as $sent => $saved) {
            $response = self::request('PUT', '/api/users/current', $user->getId(), $body + ['is_sharing_teams_with_peers' => $sent]);
            $this->assertEquals(200, $response->getStatusCode(), "Sent $sent");
            $this->assertSame($saved, $mapper->getById($user->getId())->getIsSharingTeamsWithPeers(), "Sent $sent");
        }
    }

    /**
     * The language changed in the profile: the pages' too (the lang cookie), at once, not at the next sign-in;
     * unchanged, no cookie
     */
    #[Test]
    public function theLanguageChangedSwitchesThePages(): void
    {
        $user = self::createUser('language');
        $body = ['firstname' => 'Profile', 'middlename' => '', 'lastname' => 'language', 'is_sharing_teams_with_peers' => '0', 'is_sharing_teams_across_org' => '0'];

        $changed = self::request('PUT', '/api/users/current', $user->getId(), $body + ['language' => 'fr-FR']);
        $this->assertEquals(200, $changed->getStatusCode());
        $cookies = implode("\n", $changed->getHeader('Set-Cookie'));
        $this->assertMatchesRegularExpression('/^lang=fr-FR;/m', $cookies, 'The pages in French from now on');

        $unchanged = self::request('PUT', '/api/users/current', $user->getId(), $body + ['language' => 'fr-FR']);
        $this->assertDoesNotMatchRegularExpression('/^lang=/m', implode("\n", $unchanged->getHeader('Set-Cookie')), 'Unchanged: no cookie');

        //--- The next page, with that cookie: in French
        $page = self::request('GET', '/views/users/current', $user->getId(), null, 'lang=fr-FR');
        $this->assertStringContainsString('<html lang="fr', (string) $page->getBody());
    }

    /**
     * A public email domain: nobody to share with, the message only (no option, no Save)
     */
    #[Test]
    public function aPublicDomainHasNobodyToShareWith(): void
    {
        $user = self::createUser('public', '@gmail.com');
        $page = self::page('/views/users/current', $user->getId());
        $sharing = substr($page, (int) strpos($page, 'id="sharing"'), (int) strpos($page, 'id="connected-accounts"') - (int) strpos($page, 'id="sharing"'));

        $this->assertStringContainsString("there's no colleague to share with", $sharing);
        $this->assertStringNotContainsString('type="checkbox"', $sharing);
        $this->assertStringNotContainsString('user-submit', $sharing, 'Nothing to save');
        $this->assertStringContainsString('<input type="hidden" name="is_sharing_teams_with_peers" value="0"/>', $sharing, 'Sent off: it can\'t be on (Users\Entity)');
    }

    /**
     * An administrator's view of a user: its controls, none of My Profile's sections
     */
    #[Test]
    public function anAdministratorsViewIsNotMyProfile(): void
    {
        $user = self::createUser('admin-view');
        $page = self::page('/views/users/' . $user->getId(), self::ADMIN);

        $this->assertStringContainsString('name="roles[]"', $page);
        $this->assertStringContainsString('id="button-inactivate"', $page, 'Active: inactivate');
        foreach (['id="api-tokens"', 'id="connected-accounts"', 'id="delete-account"'] as $section) {
            $this->assertStringNotContainsString($section, $page, "My Profile's: $section");
        }
    }

    /**
     * An active Scrum Master, signed in once (its last sign-in shown)
     *
     * @param string $name
     * @param string $domain A company's by default
     *
     * @return \Users\Entity
     */
    private static function createUser(string $name, string $domain = '@acme.example'): \Users\Entity
    {
        $db = Env::getDb();
        $mapper = new \Users\Mapper($db);
        $user = $mapper->save(new \Users\Entity([
            'email' => self::PREFIX . $name . $domain, 'firstname' => 'Profile', 'lastname' => $name,
        ]));
        $user = (new \Users\Activation($db))->autoActivate($user);

        return $mapper->updateConnectedOn($user);
    }

    /**
     * A page, signed in as a user
     *
     * @param string $uri
     * @param int $userId
     *
     * @return string
     */
    private static function page(string $uri, int $userId): string
    {
        $response = self::request('GET', $uri, $userId);
        self::assertEquals(200, $response->getStatusCode(), $uri);

        return (string) $response->getBody();
    }

    /**
     * A request, signed in as a user
     *
     * @param string $method
     * @param string $uri
     * @param int $userId
     * @param array<string, mixed>|null $json A body, as JSON
     * @param string $cookies More cookies, f.e. `lang=fr-FR`
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    private static function request(string $method, string $uri, int $userId, ?array $json = null, string $cookies = ''): \Psr\Http\Message\ResponseInterface
    {
        $user = (new \Users\Mapper(Env::getDb()))->getById($userId);
        $jwt = (string) (new \Auth\Jwt(new \GuzzleHttp\Psr7\Request('GET', 'http://localhost/')))->withUser($user);
        $client = new Client(['base_uri' => 'http://localhost/', 'allow_redirects' => false, 'http_errors' => false]);

        $headers = ['Cookie' => 'token=' . $jwt . ($cookies === '' ? '' : '; ' . $cookies)];

        return $client->request($method, $uri, ['headers' => $headers] + ($json === null ? [] : ['json' => $json]));
    }

}
