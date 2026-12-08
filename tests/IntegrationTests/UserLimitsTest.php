<?php
/**
 * Class UserLimitsTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use Core\Exception\TooManyRequests;
use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\AfterClass;
use PHPUnit\Framework\Attributes\BeforeClass;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use Tests\Core\IntegrationTest;
use Users\Limits;

/**
 * Class UserLimitsTest
 *
 * What an account can create (Users\Limits):
 * - an auto-activated account owns 3 teams until an administrator confirms it (the user's page: Confirm), then more
 * - every account: the day's teams, surveys (429 over the limit; a survey refused, its name taken, not counted); not
 *   the users' administrators
 * - My teams: a limit reached is said, its buttons (New team, Start a survey) disabled with the reason as their title
 *
 * Fixtures: a Scrum Master with a `user-limits-test-` email, auto-activated, and its teams `user-limits-test-`, deleted
 * before and after (its daily counts: on cascade).
 *
 * @package Tests\IntegrationTests
 */
class UserLimitsTest extends IntegrationTest
{

    /** @var string Prefix of the fixtures */
    private const PREFIX = 'user-limits-test-';

    /** @var int The administrator confirming the account */
    private const ADMIN = 1;

    /**
     * Delete the fixtures: the teams, their ownership, the user and its roles
     */
    #[BeforeClass]
    #[AfterClass]
    public static function deleteFixtures(): void
    {
        $db = Env::getDb();
        foreach ($db->query("SELECT team_id FROM team WHERE name LIKE '" . self::PREFIX . "%'")->fetchAll(\PDO::FETCH_COLUMN) as $teamId) {
            $db->prepare('DELETE FROM survey WHERE team_id = ?')->execute([$teamId]);
            $db->prepare('DELETE FROM ownership WHERE team_id = ?')->execute([$teamId]);
            $db->prepare('DELETE FROM team WHERE team_id = ?')->execute([$teamId]);
        }
        $db->exec("DELETE r FROM role r JOIN user u USING (user_id) WHERE u.email LIKE '" . self::PREFIX . "%'");
        $db->exec("DELETE FROM user WHERE email LIKE '" . self::PREFIX . "%'");
    }

    /**
     * Auto-activated: 3 teams, the 4th refused (429), New team disabled; the user's page shows the account to confirm;
     * confirmed by an administrator: a 4th team, New team enabled
     */
    #[Test]
    public function teamsUntilConfirmed(): void
    {
        $user = self::createUser('quota');
        $jwt = self::jwt($user->getId());

        //--- No team yet: the welcome's New team, enabled
        $this->assertButtons($jwt, null, null);

        for ($i = 1; $i <= Limits::TEAMS_UNTIL_CONFIRMED; $i++) {
            $this->assertEquals(201, self::postTeam($jwt, "quota-$i")->getStatusCode(), "Team $i");
        }
        $this->assertEquals(429, self::postTeam($jwt, 'quota-over')->getStatusCode());
        $this->assertButtons($jwt, 'Your new account has 3 teams, the most until an administrator confirms it.', null);

        //--- The administrator's pages: to confirm
        $admin = ['headers' => ['Cookie' => 'token=' . self::jwt(self::ADMIN)]];
        $page = (string) self::guest()->get('/views/users/' . $user->getId(), $admin)->getBody();
        $this->assertStringContainsString('id="button-confirm"', $page);
        $this->assertStringContainsString('3 teams at most until then', $page);

        //--- Not by the user, by an administrator
        $confirm = ['json' => [['op' => 'replace', 'path' => '/confirmed', 'value' => 1]]];
        $this->assertEquals(403, self::guest()->patch('/api/users/' . $user->getId(), $confirm + ['headers' => ['Cookie' => 'token=' . $jwt]])->getStatusCode());
        $this->assertTrue(self::user($user->getId())->isAwaitingConfirmation());

        $response = self::guest()->patch('/api/users/' . $user->getId(), $confirm + $admin);
        $this->assertEquals(200, $response->getStatusCode(), 'As the other patches');
        $this->assertNotNull(self::user($user->getId())->getConfirmedOn());
        $this->assertFalse(self::user($user->getId())->isAwaitingConfirmation());
        $page = (string) self::guest()->get('/views/users/' . $user->getId(), $admin)->getBody();
        $this->assertStringNotContainsString('id="button-confirm"', $page);

        $this->assertButtons($jwt, null, null);
        $this->assertEquals(201, self::postTeam($jwt, 'quota-confirmed')->getStatusCode());
    }

    /**
     * The day's teams and surveys: refused over the limit (429), counted per user and per day; New team and Start a
     * survey disabled
     */
    #[Test]
    public function dailyLimits(): void
    {
        $user = self::createUser('daily');
        Env::getDb()->prepare('UPDATE user SET confirmed_on = NOW() WHERE user_id = ?')->execute([$user->getId()]);
        $jwt = self::jwt($user->getId());

        $team = json_decode((string) self::postTeam($jwt, 'daily')->getBody(), true);
        $this->assertEquals(1, self::todayCount($user->getId(), Limits::TEAM));
        $this->assertButtons($jwt, null, null);

        //--- The limits reached today; yesterday's count doesn't matter
        self::setCount($user->getId(), Limits::TEAM, Limits::DAILY[Limits::TEAM]);
        self::setCount($user->getId(), Limits::SURVEY, Limits::DAILY[Limits::SURVEY]);
        Env::getDb()->prepare("INSERT INTO user_daily_count (user_id, action, day, count) VALUES (?, 'picture', CURDATE() - INTERVAL 1 DAY, 99)")->execute([$user->getId()]);

        $this->assertEquals(429, self::postTeam($jwt, 'daily-over')->getStatusCode());
        $survey = self::guest()->post('/api/teams/' . $team['team_id'] . '/surveys', ['headers' => ['Cookie' => 'token=' . $jwt], 'json' => ['name' => self::PREFIX . 'survey']]);
        $this->assertEquals(429, $survey->getStatusCode());
        $this->assertButtons($jwt, "You've created 6 teams today, the daily limit: retry tomorrow.", "You've started 30 surveys today, the daily limit: retry tomorrow.");

        $limits = new Limits(Env::getDb());
        $limits->consume($user->getId(), Limits::PICTURE);
        $this->assertEquals(1, self::todayCount($user->getId(), Limits::PICTURE));
        $this->expectException(TooManyRequests::class);
        $limits->consume($user->getId(), Limits::TEAM);
    }

    /**
     * A survey refused (its name taken: 409) isn't counted: only the ones created
     */
    #[Test]
    public function duplicateSurveyNotCounted(): void
    {
        $user = self::createUser('duplicate');
        $jwt = self::jwt($user->getId());
        $team = json_decode((string) self::postTeam($jwt, 'duplicate')->getBody(), true);
        $post = fn () => self::guest()->post('/api/teams/' . $team['team_id'] . '/surveys', ['headers' => ['Cookie' => 'token=' . $jwt], 'json' => ['name' => self::PREFIX . 'sprint 1']]);

        $this->assertEquals(201, $post()->getStatusCode());
        $this->assertEquals(1, self::todayCount($user->getId(), Limits::SURVEY));
        $this->assertEquals(409, $post()->getStatusCode());
        $this->assertEquals(409, $post()->getStatusCode());
        $this->assertEquals(1, self::todayCount($user->getId(), Limits::SURVEY), 'The duplicates not counted');
    }

    /**
     * The users' administrators: no daily limits, nothing counted
     */
    #[Test]
    public function administratorsNotLimited(): void
    {
        $before = self::todayCount(self::ADMIN, Limits::SURVEY);
        for ($i = 0; $i <= Limits::DAILY[Limits::SURVEY]; $i++) {
            (new Limits(Env::getDb()))->consume(self::ADMIN, Limits::SURVEY);
        }
        $this->assertEquals($before, self::todayCount(self::ADMIN, Limits::SURVEY));
    }

    /**
     * My teams: the limits reached said, New team and Start a survey disabled with the reason as their title; enabled
     * otherwise (a link to the new team's page)
     *
     * @param string $jwt
     * @param string|null $team Why New team is disabled
     * @param string|null $survey Why Start a survey is disabled (the user's teams have a survey to start)
     */
    private function assertButtons(string $jwt, ?string $team, ?string $survey): void
    {
        $page = (string) self::guest()->get('/views/teams', ['headers' => ['Cookie' => 'token=' . $jwt]])->getBody();
        $title = static fn (string $reason) => 'disabled title="' . htmlspecialchars($reason, ENT_QUOTES) . '"';

        $this->assertMatchesRegularExpression('/class="button is-primary new-team"/', $page, 'New team');
        if ($team === null) {
            $this->assertStringContainsString('<a href="/views/teams/new" class="button is-primary new-team">', $page);
            $this->assertStringNotContainsString('<button type="button" class="button is-primary new-team"', $page);
        } else {
            $this->assertStringNotContainsString('href="/views/teams/new"', $page);
            $this->assertStringContainsString('<button type="button" class="button is-primary new-team" ' . $title($team) . '>', $page);
        }

        //--- Start a survey: its name and its pattern for the modal, then disabled with the reason, or not
        $buttons = preg_match_all('/<button type="button" class="button is-primary add-survey" data-survey-name="[^"]*" data-survey-pattern="[^"]*"([^>]*)>/', $page, $matches);
        $disabled = count(array_filter($matches[1], static fn (string $attributes) => $attributes !== ''));
        if ($survey === null) {
            $this->assertEquals(0, $disabled, 'Start a survey enabled');
        } else {
            $this->assertGreaterThan(0, $buttons, 'Start a survey');
            $this->assertEquals([' ' . $title($survey)], array_unique($matches[1]), 'Start a survey disabled');
        }

        //--- Said above
        foreach (array_filter([$team, $survey]) as $reason) {
            $this->assertMatchesRegularExpression('/<div id="limits-reached"[^>]*>.*' . preg_quote(htmlspecialchars($reason, ENT_QUOTES), '/') . '/s', $page);
        }
        if ($team === null && $survey === null) {
            $this->assertStringNotContainsString('id="limits-reached"', $page);
        }
    }

    /**
     * POST /api/teams
     *
     * @param string $jwt
     * @param string $name
     *
     * @return ResponseInterface
     */
    private static function postTeam(string $jwt, string $name): ResponseInterface
    {
        return self::guest()->post('/api/teams', ['headers' => ['Cookie' => 'token=' . $jwt], 'json' => ['name' => self::PREFIX . $name]]);
    }

    /**
     * A Scrum Master, auto-activated, not confirmed yet
     *
     * @param string $name
     *
     * @return \Users\Entity
     */
    private static function createUser(string $name): \Users\Entity
    {
        $db = Env::getDb();
        $user = (new \Users\Mapper($db))->save(new \Users\Entity([
            'email' => self::PREFIX . $name . '@acme.example', 'firstname' => 'Limits', 'lastname' => $name,
        ]));

        return (new \Users\Activation($db))->autoActivate($user);
    }

    /**
     * @param int $userId
     *
     * @return \Users\Entity
     */
    private static function user(int $userId): \Users\Entity
    {
        return (new \Users\Mapper(Env::getDb()))->getById($userId);
    }

    /**
     * Today's count of an action
     *
     * @param int $userId
     * @param string $action
     *
     * @return int
     */
    private static function todayCount(int $userId, string $action): int
    {
        $stmt = Env::getDb()->prepare('SELECT count FROM user_daily_count WHERE user_id = ? AND action = ? AND day = CURDATE()');
        $stmt->execute([$userId, $action]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @param int $userId
     * @param string $action
     * @param int $count
     */
    private static function setCount(int $userId, string $action, int $count): void
    {
        Env::getDb()->prepare('INSERT INTO user_daily_count (user_id, action, day, count) VALUES (:user_id, :action, CURDATE(), :count)
            ON DUPLICATE KEY UPDATE count = :count2')->execute(['user_id' => $userId, 'action' => $action, 'count' => $count, 'count2' => $count]);
    }

    /**
     * The login cookie of a user
     *
     * @param int $userId
     *
     * @return string
     */
    private static function jwt(int $userId): string
    {
        return (string) (new \Auth\Jwt(new \GuzzleHttp\Psr7\Request('GET', 'http://localhost/')))->withUser(self::user($userId));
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
