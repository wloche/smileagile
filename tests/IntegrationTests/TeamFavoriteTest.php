<?php
/**
 * Class TeamFavoriteTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Core\Env;
use PHPUnit\Framework\Attributes\AfterClass;
use PHPUnit\Framework\Attributes\BeforeClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class TeamFavoriteTest
 *
 * My teams (/views/teams) as a TEAMS.ADMIN, who sees every team: a favorite is the owner's (`ownership.is_favorite`),
 * so a team the admin doesn't own has no favorite button to click, only a disabled star; their own teams keep theirs.
 *
 * Fixtures: a user with a `team-favorite-test-` email and their team, deleted before and after.
 *
 * @package Tests\IntegrationTests
 */
class TeamFavoriteTest extends IntegrationTest
{

    /** @var int The admin (TEAMS.ADMIN) */
    protected $_userId = 1;

    /** @var string Prefix of the fixtures */
    private const PREFIX = 'team-favorite-test-';

    /**
     * Delete the fixtures (the team goes with its only owner)
     */
    #[BeforeClass]
    #[AfterClass]
    public static function deleteFixtures(): void
    {
        $db = Env::getDb();
        foreach ($db->query("SELECT user_id FROM user WHERE email LIKE '" . self::PREFIX . "%'")->fetchAll(\PDO::FETCH_COLUMN) as $userId) {
            (new \Users\Deletion($db))->delete((new \Users\Mapper($db))->getById($userId));
        }
    }

    /**
     * Another user's team: a disabled star, no favorite button (its ownership ID would be empty: a 404)
     */
    #[Test]
    public function notOwnedTeam(): void
    {
        $db = Env::getDb();
        $db->prepare("INSERT INTO user (uuid, api_key, email, firstname, lastname, hash, is_email_validated, is_active)
            VALUES (UUID(), UUID(), :email, 'Team', 'Favorite', '', 1, 1)")->execute(['email' => self::PREFIX . 'owner@example.com']);
        $ownerId = (int) $db->lastInsertId();
        $db->prepare("INSERT INTO team (uuid, name) VALUES (UUID(), :name)")->execute(['name' => self::PREFIX . 'team']);
        $teamId = (int) $db->lastInsertId();
        $db->prepare("INSERT INTO ownership (user_id, resource, team_id) VALUES (:user_id, 'teams', :team_id)")
            ->execute(['user_id' => $ownerId, 'team_id' => $teamId]);

        $page = (string) $this->getHttp()->get('/views/teams')->getBody();

        $row = self::row($page, $teamId);
        $this->assertStringNotContainsString('is-small favorite', explode('</td>', $row)[0], 'No favorite button');
        $this->assertStringContainsString('disabled', explode('</td>', $row)[0]);

        $this->assertStringNotContainsString('data-id=""', $page, 'No favorite button without its ownership');
        $owned = $db->query("SELECT team_id FROM ownership WHERE user_id = {$this->_userId} AND resource = 'teams' LIMIT 1")->fetchColumn();
        if ($owned !== false) {
            $this->assertMatchesRegularExpression('/class="button is-small favorite" data-value="[01]" data-id="\d+"/', self::row($page, (int) $owned), 'An owned team keeps its button');
        }
    }

    /**
     * The row of a team in My teams
     *
     * @param string $page
     * @param int $teamId
     *
     * @return string
     */
    private static function row(string $page, int $teamId): string
    {
        $start = strpos($page, 'id="team-' . $teamId . '"');
        self::assertNotFalse($start, "Team #$teamId is listed");

        return substr($page, $start, (int) strpos($page, '</tr>', $start) - $start);
    }

}
