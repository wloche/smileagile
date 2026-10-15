<?php
/**
 * Class DemoTeamPhoenixTest
 *
 * @package Tests\UnitTests
 */

namespace Tests\UnitTests;

use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class DemoTeamPhoenixTest
 *
 * The demo team "Phoenix": the same data in the replayable script (datatest_team_phoenix.sql) and in the upgrade that
 * brings it to production (upgrade-00022.sql)
 *
 * @package Tests\UnitTests
 */
class DemoTeamPhoenixTest extends UnitTest
{
    private const DATATEST = __DIR__ . '/../../scripts/database/datatest_team_phoenix.sql';
    private const UPGRADE = __DIR__ . '/../../scripts/database/upgrades/upgrade-00022.sql';

    /**
     * The statements between the USE and the commit (the upgrade: and its version)
     *
     * @param string $file
     * @return string
     */
    private static function body(string $file): string
    {
        $sql = (string) file_get_contents($file);
        $sql = preg_replace('/^USE `team_happiness` ;\s*/', '', $sql);
        $sql = preg_replace('/\s*update setting set value = \d+.*$/s', '', $sql);

        return trim(preg_replace('/\s*commit;\s*$/', '', $sql));
    }

    #[Test]
    public function theUpgradeHasTheSameDataAsTheScript(): void
    {
        $this->assertSame(self::body(self::DATATEST), self::body(self::UPGRADE));
    }

    #[Test]
    public function theUpgradeIsReplayableAndSetsItsVersion(): void
    {
        $sql = (string) file_get_contents(self::UPGRADE);

        //--- The previous copy deleted first, found by its uuid
        $this->assertLessThan(strpos($sql, 'insert into team'), strpos($sql, 'delete from team where team_id = @phoenix'));
        $this->assertSame(19, substr_count($sql, 'insert into survey'));
        $this->assertStringContainsString("set value = 22, updated_on = CURRENT_TIME", $sql);
        //--- No owner found: no failure (ownership.user_id is NOT NULL)
        $this->assertStringContainsString('where @owner is not null', $sql);
    }
}
