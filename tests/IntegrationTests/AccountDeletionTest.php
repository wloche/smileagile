<?php
/**
 * Class AccountDeletionTest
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
use Users\Deletion;

/**
 * Class AccountDeletionTest
 *
 * A user deletes their own account from My Profile (`DELETE /api/users/current`), confirmed with their email:
 * - a team or an organization with other owners stays with them, handed over
 * - a team or an organization of this user only is deleted with its content (in PROD too), its picture file as well
 * - the messages the user wrote as an administrator stay, without their author
 * - nothing else is left about the user; signed out, their login cookie no longer works
 *
 * And every table referencing a user, a team, a survey or an organization has its rule: a new one fails here.
 *
 * Fixtures: the users with an `account-deletion-test-` email, their teams and organizations, deleted before and after.
 *
 * @package Tests\IntegrationTests
 */
class AccountDeletionTest extends IntegrationTest
{

    /** @var string Prefix of the fixtures' emails and names */
    private const PREFIX = 'account-deletion-test-';

    /** @var string The sole-owned team's picture, in public/assets/images/teams */
    private const PICTURE = 'account-deletion-test.png';

    /**
     * Delete the fixtures
     */
    #[BeforeClass]
    #[AfterClass]
    public static function deleteFixtures(): void
    {
        $db = Env::getDb();
        $users = $db->query("SELECT user_id FROM user WHERE email LIKE '" . self::PREFIX . "%'")->fetchAll(\PDO::FETCH_COLUMN);
        foreach ($users as $userId) {
            (new Deletion($db))->delete((new \Users\Mapper($db))->getById($userId));
        }
        $db->exec("DELETE FROM message WHERE subject LIKE '" . self::PREFIX . "%'");
        @unlink(self::picturePath());
    }

    /**
     * The tables referencing a user, a team, a survey or an organization: each has its rule in the deletion. A new
     * table fails here until its rule is written ({@see Deletion::USER_REFERENCES}, {@see \Teams\Mapper::delete()},
     * {@see \Organizations\Mapper::delete()})
     */
    #[Test]
    public function everyReferenceHasItsRule(): void
    {
        $references = static function (string $table): array {
            $stmt = Env::getDb()->prepare("SELECT DISTINCT table_name FROM information_schema.key_column_usage
                WHERE table_schema = 'team_happiness' AND referenced_table_name = :table ORDER BY table_name");
            $stmt->execute(['table' => $table]);

            return $stmt->fetchAll(\PDO::FETCH_COLUMN);
        };

        $expected = array_keys(Deletion::USER_REFERENCES);
        sort($expected);
        $this->assertEquals($expected, $references('user'), 'A table references user: give it a rule in Deletion');
        $this->assertEquals(['mcp_access_log', 'organization_team', 'ownership', 'survey', 'teammate', 'token'], $references('team'), 'Teams\Mapper::delete()');
        $this->assertEquals(['mcp_access_log', 'vote'], $references('survey'), 'Teams\Mapper::delete(): the surveys');
        $this->assertEquals(['organization_team', 'ownership', 'token'], $references('organization'), 'Organizations\Mapper::delete()');
    }

    /**
     * The whole deletion, from My Profile
     */
    #[Test]
    public function deleteOwnAccount(): void
    {
        $db = Env::getDb();
        $user = self::createUser('leaving');
        $other = self::createUser('staying');
        $userId = $user->getId();
        $otherId = $other->getId();

        //--- A team of this user only: surveys, votes, a public chart link, a teammate, a picture, a link to an organization
        $soleTeam = self::insert('team', ['uuid' => uniqid('t', true), 'name' => self::PREFIX . 'sole team', 'picture_name' => self::PICTURE]);
        self::insert('ownership', ['user_id' => $userId, 'resource' => 'teams', 'team_id' => $soleTeam]);
        $survey = self::insert('survey', ['uuid' => uniqid('s', true), 'name' => 'Sprint 1', 'is_anonymous' => 1, 'team_id' => $soleTeam]);
        self::insert('vote', ['survey_id' => $survey, 'happiness' => 4, 'comment' => 'Fine']);
        self::insert('vote', ['survey_id' => $survey, 'happiness' => 2]);
        self::insert('token', ['resource' => 'teams', 'team_id' => $soleTeam, 'jwt' => 'x']);
        self::insert('teammate', ['team_id' => $soleTeam, 'first_name' => 'A', 'last_name' => 'B', 'email' => 'ab@example.com']);
        file_put_contents(self::picturePath(), 'png');

        //--- A team shared with another owner: its user_id is this user's
        $sharedTeam = self::insert('team', ['uuid' => uniqid('t', true), 'name' => self::PREFIX . 'shared team', 'user_id' => $userId]);
        self::insert('ownership', ['user_id' => $userId, 'resource' => 'teams', 'team_id' => $sharedTeam]);
        self::insert('ownership', ['user_id' => $otherId, 'resource' => 'teams', 'team_id' => $sharedTeam]);

        //--- An organization of this user only, linked to both teams; another one shared
        $soleOrganization = self::insert('organization', ['user_id' => $userId, 'uuid' => uniqid('o', true), 'name' => self::PREFIX . 'sole organization']);
        self::insert('organization_team', ['organization_id' => $soleOrganization, 'team_id' => $soleTeam]);
        self::insert('organization_team', ['organization_id' => $soleOrganization, 'team_id' => $sharedTeam]);
        self::insert('token', ['resource' => 'organizations', 'organization_id' => $soleOrganization, 'jwt' => 'x']);
        $sharedOrganization = self::insert('organization', ['user_id' => $userId, 'uuid' => uniqid('o', true), 'name' => self::PREFIX . 'shared organization']);
        self::insert('ownership', ['user_id' => $otherId, 'resource' => 'organizations', 'organization_id' => $sharedOrganization]);

        //--- A message written as an administrator, one received; an access token; a connected account
        $written = self::insert('message', ['roles' => 'ADMIN', 'subject' => self::PREFIX . 'written', 'body' => 'b', 'owner_id' => $userId]);
        $received = self::insert('message', ['roles' => 'ADMIN', 'subject' => self::PREFIX . 'received', 'body' => 'b', 'owner_id' => $otherId]);
        self::insert('message_user', ['message_id' => $received, 'user_id' => $userId]);
        self::insert('api_token', ['user_id' => $userId, 'name' => 'n', 'token_hash' => hash('sha256', uniqid('', true)), 'token_prefix' => 'sa_x', 'expires_on' => '2099-01-01']);
        (new \SocialLogin\Mapper($db))->create($userId, 'dev', 'account-deletion-test-subject', null);

        $jwt = self::jwt($user);

        //--- My Profile: the plan, with the export offered for the team deleted
        $profile = (string) self::guest()->get('/views/users/current', ['headers' => ['Cookie' => 'token=' . $jwt]])->getBody();
        $plan = substr($profile, (int) strpos($profile, 'id="delete-account-plan"'));
        $this->assertStringContainsString('href="/api/teams/' . $soleTeam . '/export"', $plan);
        $this->assertStringContainsString(self::PREFIX . 'shared team</strong>:', $plan);
        $this->assertStringContainsString('Social staying', $plan, 'The other owner named');
        //--- In the future tense: nothing deleted yet
        $this->assertStringContainsString('will be deleted, with its surveys, votes and comments.', $plan);
        $this->assertStringContainsString('will stay, with its other owners:', $plan);
        $this->assertStringContainsString('Your teams and departments, once your account is deleted:', $profile);
        $this->assertStringNotContainsString('/api/teams/' . $sharedTeam . '/export', $plan, 'Kept: no export needed');

        //--- Not confirmed: nothing deleted
        foreach ([[], ['email' => 'someone-else@example.com']] as $body) {
            $refused = self::guest()->delete('/api/users/current', ['headers' => ['Cookie' => 'token=' . $jwt], 'json' => $body]);
            $this->assertEquals(422, $refused->getStatusCode());
        }
        $this->assertEquals(1, self::rows('user', 'user_id', $userId));

        //--- Confirmed (the email's case doesn't matter): deleted, signed out
        $deleted = self::guest()->delete('/api/users/current', ['headers' => ['Cookie' => 'token=' . $jwt], 'json' => ['email' => strtoupper($user->getEmail())]]);
        $this->assertEquals(204, $deleted->getStatusCode());
        $this->assertContains('token=deleted', array_map(static fn ($cookie) => explode(';', $cookie)[0], $deleted->getHeader('Set-Cookie')));

        //--- Nothing left about the user
        foreach (['user', 'role', 'ownership', 'api_token', 'user_identity', 'message_user'] as $table) {
            $this->assertEquals(0, self::rows($table, 'user_id', $userId), $table);
        }
        $this->assertNull($db->query("SELECT owner_id FROM message WHERE message_id = $written")->fetchColumn(), 'The message stays, without its author');

        //--- The sole-owned team and organization: deleted with their content
        $this->assertEquals(0, self::rows('team', 'team_id', $soleTeam));
        foreach (['survey', 'token', 'teammate', 'organization_team', 'ownership'] as $table) {
            $this->assertEquals(0, self::rows($table, 'team_id', $soleTeam), "team's $table");
        }
        $this->assertEquals(0, self::rows('vote', 'survey_id', $survey));
        $this->assertFileDoesNotExist(self::picturePath());
        $this->assertEquals(0, self::rows('organization', 'organization_id', $soleOrganization));
        $this->assertEquals(0, self::rows('token', 'organization_id', $soleOrganization));

        //--- The shared ones: handed over to the other owner
        $this->assertEquals($otherId, (int) $db->query("SELECT user_id FROM team WHERE team_id = $sharedTeam")->fetchColumn());
        $this->assertEquals([$otherId], array_map('intval', $db->query("SELECT user_id FROM ownership WHERE team_id = $sharedTeam")->fetchAll(\PDO::FETCH_COLUMN)));
        $this->assertEquals($otherId, (int) $db->query("SELECT user_id FROM organization WHERE organization_id = $sharedOrganization")->fetchColumn());

        //--- The login cookie of the deleted user no longer works
        $this->assertNotEquals(200, self::guest()->get('/api/users/current', ['headers' => ['Cookie' => 'token=' . $jwt]])->getStatusCode());
    }

    /**
     * Another user's account: never through /users/current (it is always the logged in user's)
     */
    #[Test]
    public function notLoggedIn(): void
    {
        $this->assertEquals(401, self::guest()->delete('/api/users/current', ['json' => ['email' => 'x@example.com']])->getStatusCode());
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
            'firstname'          => 'Social',
            'lastname'           => $name,
            'is_email_validated' => 1,
            'is_active'          => 1,
        ]);
        $user->computeHash('a password');
        $user = (new \Users\Mapper(Env::getDb()))->save($user);
        self::insert('role', ['user_id' => $user->getId(), 'role' => 'TEAMS.OWNER']);

        return (new \Users\Mapper(Env::getDb()))->getById($user->getId());
    }

    /**
     * @param string $table
     * @param array $row
     *
     * @return int The new ID
     */
    private static function insert(string $table, array $row): int
    {
        $db = Env::getDb();
        $db->prepare("INSERT INTO `$table` (`" . implode('`, `', array_keys($row)) . '`) VALUES (:' . implode(', :', array_keys($row)) . ')')
            ->execute($row);

        return (int) $db->lastInsertId();
    }

    /**
     * @param string $table
     * @param string $column
     * @param int $id
     *
     * @return int
     */
    private static function rows(string $table, string $column, int $id): int
    {
        $stmt = Env::getDb()->prepare("SELECT COUNT(*) FROM `$table` WHERE `$column` = :id");
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetchColumn();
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
     * @return string
     */
    private static function picturePath(): string
    {
        return dirname(__DIR__, 2) . '/public/assets/images/teams/' . self::PICTURE;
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
