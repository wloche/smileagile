<?php
/**
 * Class DirectoryReviewerDataTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Admin\DirectoryReviewer;
use Auth\Acl;
use Core\Env;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class DirectoryReviewerDataTest
 *
 * The directory reviewer's sample data (`datatest_organization_directory-review.sql`, replayed by Admin\DirectoryReviewer):
 * its account, a copy of the demo department with the demo's surveys and votes, the demo itself untouched; a reset
 * brings the copy back, what the reviewer added to it gone. The reset from the app: a site administrator's only.
 *
 * @package Tests\IntegrationTests
 */
class DirectoryReviewerDataTest extends IntegrationTest
{

    /** A site administrator */
    protected ?int $_userId = 1;

    /** @var int A Scrum Master, no site administrator */
    private const USER_2 = 2;

    /**
     * The account, its roles, its copy of the demo
     */
    #[Test]
    public function copy(): void
    {
        $demo = self::counts('demo0');
        $this->assertGreaterThan(0, $demo['surveys'], 'The demo data first (database.sql, upgrade-00022.sql)');
        $this->assertStringContainsString("'" . DirectoryReviewer::EMAIL . "'", (string) file_get_contents(DirectoryReviewer::SCRIPT));

        (new DirectoryReviewer(Env::getDb()))->reset();
        $db = Env::getDb();

        $reviewer = $db->query("SELECT user_id, is_active FROM user WHERE email = '" . DirectoryReviewer::EMAIL . "'")->fetch(\PDO::FETCH_ASSOC);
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
     * A reset: what the reviewer added (a survey, a vote, chart links) gone, the copy as the demo again, the account kept
     */
    #[Test]
    public function resetRemovesTheReviewersAdditions(): void
    {
        $directoryReviewer = new DirectoryReviewer(Env::getDb());
        $directoryReviewer->reset();
        $userId = $directoryReviewer->status()['user_id'];
        self::addAsTheReviewer(true);
        $this->assertSame(1, $directoryReviewer->status()['added_surveys']);

        $directoryReviewer->reset();

        $this->assertSame(self::counts('demo0'), self::counts('demo1'));
        $this->assertSame(0, $directoryReviewer->status()['added_surveys']);
        $db = Env::getDb();
        $this->assertSame(0, (int) $db->query("SELECT count(*) FROM token k LEFT JOIN team t USING (team_id)
            LEFT JOIN organization o ON o.organization_id = k.organization_id WHERE t.uuid LIKE 'demo1%' OR o.uuid LIKE 'demo1%'")->fetchColumn());
        $this->assertSame($userId, $directoryReviewer->status()['user_id'], 'The account kept');
    }

    /**
     * POST /api/admin/directory-reviewer/reset: a site administrator resets the copy, its state returned
     */
    #[Test]
    public function resetFromTheApp(): void
    {
        self::addAsTheReviewer();

        $response = $this->getHttp()->post('/api/admin/directory-reviewer/reset');

        $this->assertEquals(200, $response->getStatusCode());
        $review = json_decode((string) $response->getBody(), true);
        $this->assertSame(DirectoryReviewer::EMAIL, $review['email']);
        $this->assertSame(0, $review['added_surveys']);
        $this->assertSame(self::counts('demo0')['surveys'], $review['surveys']);
    }

    /**
     * Not a site administrator (the other administrators' roles neither): refused, the copy unchanged
     */
    #[Test]
    public function resetRefused(): void
    {
        self::addAsTheReviewer();
        $this->_userId = self::USER_2;

        $status = $this->withTemporaryRoles(
            self::USER_2,
            [Acl::ROLE_TEAMS_ADMIN, Acl::ROLE_ORGANIZATIONS_ADMIN, Acl::ROLE_USERS_ADMIN],
            fn (): int => $this->getHttp()->post('/api/admin/directory-reviewer/reset', ['http_errors' => false])->getStatusCode()
        );

        $this->assertEquals(403, $status);
        $this->assertSame(1, (new DirectoryReviewer(Env::getDb()))->status()['added_surveys'], 'Unchanged');
        (new DirectoryReviewer(Env::getDb()))->reset();
    }

    /**
     * The script missing or empty: an error, not a reset that ran nothing
     */
    #[Test]
    public function resetWithoutItsScript(): void
    {
        $empty = (string) tempnam(sys_get_temp_dir(), 'review');
        try {
            foreach ([DirectoryReviewer::SCRIPT . '.missing', $empty] as $script) {
                try {
                    (new DirectoryReviewer(Env::getDb(), $script))->reset();
                    $this->fail("No error: $script");
                } catch (\RuntimeException $e) {
                    $this->assertStringContainsString($script, $e->getMessage());
                }
            }
        } finally {
            unlink($empty);
        }
    }

    /**
     * A statement in error: an error, the next statements not run, the previous ones rolled back, with PDO's exceptions
     * or without them
     */
    #[Test]
    public function resetStoppedByAStatement(): void
    {
        $db = Env::getDb();
        $db->exec('create temporary table review_test (id int) engine = InnoDB');
        $script = (string) tempnam(sys_get_temp_dir(), 'review');
        file_put_contents($script, "-- A test\ninsert into review_test values (1);\nselect * from no_such_table;\nset @review_after = 1;\ncommit;\n");
        $mode = $db->getAttribute(\PDO::ATTR_ERRMODE);
        try {
            foreach ([\PDO::ERRMODE_EXCEPTION => \PDOException::class, \PDO::ERRMODE_SILENT => \RuntimeException::class] as $errorMode => $expected) {
                $db->exec('set @review_after = null');
                $db->setAttribute(\PDO::ATTR_ERRMODE, $errorMode);
                try {
                    (new DirectoryReviewer($db, $script))->reset();
                    $this->fail("No error: mode $errorMode");
                } catch (\RuntimeException | \PDOException $e) {
                    $this->assertInstanceOf($expected, $e);
                    $this->assertStringContainsString('no_such_table', $e->getMessage());
                } finally {
                    $db->setAttribute(\PDO::ATTR_ERRMODE, $mode);
                }
                $this->assertNull($db->query('select @review_after')->fetchColumn(), "Mode $errorMode: the next not run");
                $this->assertSame(0, (int) $db->query('select count(*) from review_test')->fetchColumn(), "Mode $errorMode: rolled back");
                $this->assertFalse($db->inTransaction(), "Mode $errorMode");
            }
        } finally {
            unlink($script);
            $db->exec('drop temporary table review_test');
        }
    }

    /**
     * The script stopped after its deletes: the copy and the reviewer's additions as they were; a reset again works
     */
    #[Test]
    public function resetRolledBack(): void
    {
        $directoryReviewer = new DirectoryReviewer(Env::getDb());
        $directoryReviewer->reset();
        self::addAsTheReviewer();
        $before = self::counts('demo1');
        $script = (string) tempnam(sys_get_temp_dir(), 'review');
        file_put_contents($script, str_replace("insert into team ", "select * from no_such_table;\ninsert into team ",
            (string) file_get_contents(DirectoryReviewer::SCRIPT)));
        try {
            (new DirectoryReviewer(Env::getDb(), $script))->reset();
            $this->fail('No error');
        } catch (\PDOException $e) {
            $this->assertStringContainsString('no_such_table', $e->getMessage());
        } finally {
            unlink($script);
        }

        $this->assertSame($before, self::counts('demo1'), 'Nothing deleted');
        $this->assertSame(1, $directoryReviewer->status()['added_surveys']);

        $directoryReviewer->reset();
        $this->assertSame(0, $directoryReviewer->status()['added_surveys']);
        $this->assertSame(self::counts('demo0'), self::counts('demo1'));
    }

    /**
     * The users page: the reviewer's box and its reset button, for a site administrator
     */
    #[Test]
    public function usersPage(): void
    {
        (new DirectoryReviewer(Env::getDb()))->reset();

        $page = (string) $this->getHttp()->get('/views/users')->getBody();
        $this->assertSame(1, preg_match('/<article class="message is-info" id="directory-reviewer">.*?<\/article>/s', $page, $box));
        $this->assertStringContainsString(DirectoryReviewer::EMAIL, $box[0]);
        $this->assertStringContainsString('id="directory-reviewer-reset"', $box[0]);
        $this->assertStringContainsString(', 0 added since its reset', $box[0]);
    }

    /**
     * A users' administrator only: the users page, without the reviewer's box
     */
    #[Test]
    public function usersPageWithoutTheBox(): void
    {
        $this->_userId = self::USER_2;
        $page = $this->withTemporaryRoles(
            self::USER_2,
            [Acl::ROLE_USERS_ADMIN],
            fn (): string => (string) $this->getHttp()->get('/views/users')->getBody()
        );
        $this->assertStringContainsString('id="users"', $page, 'The users page');
        $this->assertStringNotContainsString('id="directory-reviewer"', $page);
    }

    /**
     * What a reviewer adds to the copy: a survey and its vote; chart links too
     *
     * @param bool $chartLinks
     */
    private static function addAsTheReviewer(bool $chartLinks = false): void
    {
        $db = Env::getDb();
        $teamId = (int) $db->query("SELECT team_id FROM team WHERE uuid = 'demo1phoenix000000000000000000000000'")->fetchColumn();
        $db->exec("INSERT INTO survey (uuid, name, is_anonymous, team_id) VALUES (uuid(), 'Added by the reviewer', 1, $teamId)");
        $db->exec('INSERT INTO vote (survey_id, happiness, comment) VALUES (' . (int) $db->lastInsertId() . ", 4, 'A reviewer''s vote')");
        if ($chartLinks) {
            $organizationId = (int) $db->query("SELECT organization_id FROM organization WHERE uuid LIKE 'demo1%'")->fetchColumn();
            $db->exec("INSERT INTO token (resource, team_id, jwt) VALUES ('teams', $teamId, 'x')");
            $db->exec("INSERT INTO token (resource, organization_id, jwt) VALUES ('organizations', $organizationId, 'x')");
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
