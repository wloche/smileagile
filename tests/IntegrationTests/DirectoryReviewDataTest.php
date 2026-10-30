<?php
/**
 * Class DirectoryReviewDataTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Core\Env;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class DirectoryReviewDataTest
 *
 * The directory reviewer's sample data (`datatest_organization_directory-review.sql`), run on the database: its account,
 * a copy of the demo department with the demo's surveys and votes, the demo itself untouched; a replay resets the copy,
 * what the reviewer added to it gone.
 *
 * @package Tests\IntegrationTests
 */
class DirectoryReviewDataTest extends IntegrationTest
{

    /** @var string The script */
    private const SCRIPT = __DIR__ . '/../../scripts/database/datatest_organization_directory-review.sql';

    /** @var string The reviewer's account */
    private const EMAIL = 'smileagile.io+directory-review@gmail.com';

    /**
     * The account, its roles, its copy of the demo
     */
    #[Test]
    public function copy(): void
    {
        $demo = self::counts('demo0');
        $this->assertGreaterThan(0, $demo['surveys'], 'The demo data first (database.sql, upgrade-00022.sql)');

        self::replay();
        $db = Env::getDb();

        $reviewer = $db->query("SELECT user_id, is_active FROM user WHERE email = '" . self::EMAIL . "'")->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame(1, (int) $reviewer['is_active']);
        $roles = $db->query('SELECT role FROM role WHERE user_id = ' . (int) $reviewer['user_id'])->fetchAll(\PDO::FETCH_COLUMN);
        sort($roles);
        $this->assertSame(['ORGANIZATIONS.OWNER', 'TEAMS.OWNER'], $roles, 'No administrator role');

        $this->assertSame($demo, self::counts('demo1'), 'The demo, copied');
        $this->assertSame($demo, self::counts('demo0'), 'The demo, untouched');

        $owners = $db->query("SELECT DISTINCT user_id FROM team WHERE uuid LIKE 'demo1%'
            UNION SELECT DISTINCT user_id FROM organization WHERE uuid LIKE 'demo1%'")->fetchAll(\PDO::FETCH_COLUMN);
        $this->assertSame([(int) $reviewer['user_id']], array_map('intval', $owners));
        $teams = $db->query("SELECT count(*) FROM organization_team ot JOIN organization o USING (organization_id)
            JOIN team t USING (team_id) WHERE o.uuid LIKE 'demo1%' AND t.uuid LIKE 'demo1%'")->fetchColumn();
        $this->assertSame(3, (int) $teams, 'Its department, its 3 teams');
    }

    /**
     * A replay: what the reviewer added (a survey, a vote, chart links) gone, the copy as the demo again, the account kept
     */
    #[Test]
    public function replayResets(): void
    {
        self::replay();
        $db = Env::getDb();
        $userId = (int) $db->query("SELECT user_id FROM user WHERE email = '" . self::EMAIL . "'")->fetchColumn();
        $teamId = (int) $db->query("SELECT team_id FROM team WHERE uuid = 'demo1phoenix000000000000000000000000'")->fetchColumn();
        $organizationId = (int) $db->query("SELECT organization_id FROM organization WHERE uuid LIKE 'demo1%'")->fetchColumn();

        $db->exec("INSERT INTO survey (uuid, name, is_anonymous, team_id) VALUES (uuid(), 'Added by the reviewer', 1, $teamId)");
        $db->exec('INSERT INTO vote (survey_id, happiness, comment) VALUES (' . (int) $db->lastInsertId() . ", 4, 'A reviewer''s vote')");
        $db->exec("INSERT INTO token (resource, team_id, jwt) VALUES ('teams', $teamId, 'x')");
        $db->exec("INSERT INTO token (resource, organization_id, jwt) VALUES ('organizations', $organizationId, 'x')");

        self::replay();

        $this->assertSame(self::counts('demo0'), self::counts('demo1'));
        $this->assertSame(0, (int) $db->query("SELECT count(*) FROM survey WHERE name = 'Added by the reviewer'")->fetchColumn());
        $this->assertSame(0, (int) $db->query("SELECT count(*) FROM token k LEFT JOIN team t USING (team_id)
            LEFT JOIN organization o ON o.organization_id = k.organization_id WHERE t.uuid LIKE 'demo1%' OR o.uuid LIKE 'demo1%'")->fetchColumn());
        $this->assertSame($userId, (int) $db->query("SELECT user_id FROM user WHERE email = '" . self::EMAIL . "'")->fetchColumn(), 'The account kept');
    }

    /**
     * Run the script, a statement at a time (an error isn't skipped)
     */
    private static function replay(): void
    {
        $db = Env::getDb();
        $sql = preg_replace('/^--.*$/m', '', (string) file_get_contents(self::SCRIPT));
        foreach (preg_split('/;\s*\n/', $sql) as $statement) {
            if (trim($statement) !== '') {
                $db->exec($statement);
            }
        }
    }

    /**
     * @param string $prefix The demo's uuids (demo0), or the copy's (demo1)
     *
     * @return array{teams: int, surveys: int, votes: int, comments: int, happiness: int} The surveys of the demo only
     */
    private static function counts(string $prefix): array
    {
        $row = Env::getDb()->query("SELECT count(DISTINCT t.team_id) teams, count(DISTINCT s.survey_id) surveys,
                count(v.vote_id) votes, count(v.comment) comments, coalesce(sum(v.happiness), 0) happiness
            FROM team t
                LEFT JOIN survey s ON s.team_id = t.team_id AND s.uuid LIKE '$prefix%'
                LEFT JOIN vote v ON v.survey_id = s.survey_id
            WHERE t.uuid IN ('{$prefix}phoenix000000000000000000000000', '{$prefix}griffin000000000000000000000000', '{$prefix}chimere000000000000000000000000')")
            ->fetch(\PDO::FETCH_ASSOC);

        return array_map('intval', $row);
    }

}
