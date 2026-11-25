<?php
/**
 * Class DemoDataTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class DemoDataTest
 *
 * The demo data (the department "Mythical Creatures", its teams Phoenix, Griffin and Chimère): a replayable script per
 * team, then the department's; the upgrade that brings them to production runs the same scripts (`source`). The
 * directory reviewer's copy of it: its own script, its own upgrade
 *
 * @package Tests\UnitTests
 */
class DemoDataTest extends UnitTest
{
    private const ROOT = __DIR__ . '/../..';
    private const UPGRADE = self::ROOT . '/scripts/database/upgrades/upgrade-00022.sql';
    private const REVIEW = 'scripts/database/datatest_organization_directory-review.sql';
    private const REVIEW_UPGRADE = self::ROOT . '/scripts/database/upgrades/upgrade-00024.sql';

    /** @var string[] The scripts, in their order: the teams, then the department linking them */
    private const SCRIPTS = [
        'scripts/database/datatest_team_phoenix.sql',
        'scripts/database/datatest_team_griffin.sql',
        'scripts/database/datatest_team_chimere.sql',
        'scripts/database/datatest_organization_mythical-creatures.sql',
    ];

    #[Test]
    public function theUpgradeRunsTheScriptsInOrderThenSetsItsVersion(): void
    {
        $sql = (string) file_get_contents(self::UPGRADE);

        preg_match_all('/^source (\S+)$/m', $sql, $sources);
        $this->assertSame(self::SCRIPTS, $sources[1], 'The teams first, the department last');
        $this->assertLessThan(strpos($sql, 'update setting set value = 22'), strrpos($sql, 'source '));
        $this->assertStringContainsString("set value = 22, updated_on = CURRENT_TIME", $sql);
        $this->assertStringNotContainsString('insert into', $sql, 'No data of its own: the scripts');
    }

    /**
     * @return array
     */
    public static function scriptsProvider(): array
    {
        //--- Named by their file (a data set's name: no slash, the coverage logs' file names)
        return array_combine(array_map('basename', self::SCRIPTS), array_map(fn (string $script) => [$script], self::SCRIPTS));
    }

    #[Test]
    #[DataProvider('scriptsProvider')]
    public function aScriptIsReplayable(string $script): void
    {
        $sql = (string) file_get_contents(self::ROOT . '/' . $script);

        $this->assertStringStartsWith('USE `team_happiness` ;', $sql);
        $this->assertStringNotContainsString('update setting', $sql, 'Only the upgrade sets the version');
        $this->assertStringContainsString('where @owner is not null', $sql, 'No administrator: no failure');
        //--- Its previous copy deleted before it's inserted again, the departments' links first (no cascade)
        $insert = strpos($sql, 'insert into');
        $this->assertNotFalse($insert);
        $this->assertLessThan($insert, strpos($sql, 'delete from organization_team'));
        $this->assertStringEndsWith("commit;\n", $sql);
    }

    #[Test]
    public function theTeamsHaveTheirStory(): void
    {
        $griffin = (string) file_get_contents(self::ROOT . '/scripts/database/datatest_team_griffin.sql');
        $chimere = (string) file_get_contents(self::ROOT . '/scripts/database/datatest_team_chimere.sql');
        $phoenix = (string) file_get_contents(self::ROOT . '/scripts/database/datatest_team_phoenix.sql');
        $organization = (string) file_get_contents(self::ROOT . '/scripts/database/datatest_organization_mythical-creatures.sql');

        $this->assertSame(19, substr_count($phoenix, 'insert into survey'));
        $this->assertSame(10, substr_count($griffin, 'insert into survey'));
        $this->assertSame(45, substr_count($chimere, 'insert into survey'));
        $this->assertStringContainsString('SET NAMES utf8mb4;', $chimere, 'The accents');
        $this->assertStringContainsString("'Mythical Creatures', 2, 2", $organization);
        foreach (['phoenix', 'griffin', 'chimere'] as $team) {
            $this->assertStringContainsString("'demo0{$team}000000000000000000000000'", $organization, $team);
        }
    }

    #[Test]
    public function theReviewersUpgradeRunsItsScriptThenSetsItsVersion(): void
    {
        $sql = (string) file_get_contents(self::REVIEW_UPGRADE);

        preg_match_all('/^source (\S+)$/m', $sql, $sources);
        $this->assertSame([self::REVIEW], $sources[1]);
        $this->assertLessThan(strpos($sql, 'update setting set value = 24'), strrpos($sql, 'source '));
        $this->assertStringNotContainsString('insert into', $sql, 'No data of its own: the script');

        //--- A new install at the latest upgrade's version (24, or a later one's)
        $install = (string) file_get_contents(self::ROOT . '/scripts/database/database.sql');
        $upgrades = glob(self::ROOT . '/scripts/database/upgrades/upgrade-*.sql') ?: [];
        $latest = (int) preg_replace('/\D/', '', basename((string) end($upgrades)));
        $this->assertGreaterThanOrEqual(24, $latest);
        $this->assertStringContainsString("('database', 'version', '$latest')", $install);
        $this->assertGreaterThan(strpos($install, 'source ' . self::SCRIPTS[3]), strpos($install, 'source ' . self::REVIEW), 'After the demo it copies');
    }

    /**
     * The reviewer's script: replayable, the account without a password nor an administrator role, the demo copied from
     * its rows (no survey nor vote of its own)
     */
    #[Test]
    public function theReviewersScriptCopiesTheDemo(): void
    {
        $sql = (string) file_get_contents(self::ROOT . '/' . self::REVIEW);

        $this->assertStringStartsWith('USE `team_happiness` ;', $sql);
        $this->assertStringNotContainsString('update setting', $sql, 'Only the upgrade sets the version');
        $this->assertStringEndsWith("commit;\n", $sql);

        //--- The account: no password, a Scrum Master and a department owner only
        $this->assertStringContainsString("'Directory', 'Reviewer', 'en', '###', 1, 1", $sql);
        $this->assertStringContainsString('where not exists', $sql, 'Created once, kept by a replay');
        preg_match_all("/\\(@reviewer, '([A-Z.]+)'\\)/", $sql, $roles);
        $this->assertSame(['TEAMS.OWNER', 'ORGANIZATIONS.OWNER'], $roles[1]);

        //--- Its previous copy deleted before it's inserted again; the demo's rows copied, never written twice
        $copy = strpos($sql, 'insert into team');
        $this->assertNotFalse($copy);
        foreach (['organization_team', 'token', 'ownership', 'vote', 'survey', 'teammate', 'team', 'organization'] as $table) {
            $this->assertLessThan($copy, strpos($sql, "delete from $table "), $table);
        }
        $this->assertStringNotContainsString('insert into vote (survey_id, happiness, comment) values', $sql);
        $this->assertStringNotContainsString('insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)' . "\n    values", $sql);
        foreach (['phoenix', 'griffin', 'chimere'] as $team) {
            $this->assertStringContainsString("'demo0{$team}000000000000000000000000'", $sql, $team);
        }
    }
}
