<?php
/**
 * Class TeamFavoriteTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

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
 * The admin reaches its settings and its Export/Import, not its surveys' actions.
 *
 * Fixtures: a user with a `team-favorite-test-` email and their team, deleted before and after.
 *
 * @package Tests\IntegrationTests
 */
class TeamFavoriteTest extends IntegrationTest
{

    /** The admin (TEAMS.ADMIN) */
    protected ?int $_userId = 1;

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
     * Another user's team, seen as an administrator: in "All teams (admin)", a read-only card (no favorite, no survey
     * action), its owner named, its settings (the gear, Export/Import); the user's own teams keep their favorite button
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

        //--- In the administrators' tab, not in "My teams"
        $administered = substr($page, (int) strpos($page, 'for="teams-administered"'));
        $this->assertStringContainsString('id="team-' . $teamId . '"', $administered);
        $mine = substr($page, 0, (int) strpos($page, 'for="teams-shared"'));
        $this->assertStringNotContainsString('id="team-' . $teamId . '"', $mine);

        $card = self::card($page, $teamId);
        $this->assertStringContainsString('is-readonly', $card);
        $this->assertStringNotContainsString('button favorite', str_replace(' is-small team-card-plain', '', $card), 'No favorite button');
        $this->assertStringNotContainsString('close-survey', $card, 'No survey action');
        $this->assertStringContainsString('Team Favorite', $card, 'Its owner');

        //--- Its settings: the gear, the settings page and its Export/Import
        $this->assertStringContainsString('class="team-card-settings" href="/views/teams/' . $teamId . '"', $card, 'Its settings');
        foreach (["/views/teams/$teamId", "/views/teams/$teamId/exportImport"] as $uri) {
            $response = $this->getHttp()->get($uri);
            $this->assertSame(200, $response->getStatusCode(), $uri);
            $this->assertStringContainsString(self::PREFIX . 'team', (string) $response->getBody(), $uri);
        }
        $this->assertStringContainsString('id="button-export-import"', (string) $this->getHttp()->get("/views/teams/$teamId")->getBody());

        $this->assertStringNotContainsString('data-id=""', $page, 'No favorite button without its ownership');
        $owned = $db->query("SELECT team_id FROM ownership WHERE user_id = {$this->_userId} AND resource = 'teams' LIMIT 1")->fetchColumn();
        if ($owned !== false) {
            $this->assertMatchesRegularExpression('/class="button is-small team-card-plain favorite[^"]*" type="button" data-value="[01]" data-id="\d+"/', self::card($page, (int) $owned), 'An owned team keeps its button');
        }
    }

    /**
     * The card of a team
     *
     * @param string $page
     * @param int $teamId
     *
     * @return string
     */
    private static function card(string $page, int $teamId): string
    {
        $id = strpos($page, 'id="team-' . $teamId . '"');
        self::assertNotFalse($id, "Team #$teamId is listed");
        $start = (int) strrpos(substr($page, 0, $id), '<article');

        return substr($page, $start, (int) strpos($page, '</article>', $start) - $start);
    }

}
