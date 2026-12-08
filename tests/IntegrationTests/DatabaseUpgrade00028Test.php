<?php
/**
 * Class DatabaseUpgrade00028Test
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class DatabaseUpgrade00028Test
 *
 * `upgrade-00028.sql` on a copy of the tables as production has them: `user.api_key` and its index on uuid dropped,
 * the accounts kept, the uuid still unique, the database's version 28.
 *
 * @package Tests\IntegrationTests
 */
class DatabaseUpgrade00028Test extends IntegrationTest
{

    /** @var string The copy */
    private const SCHEMA = 'team_happiness_upgrade_00028';

    /** @var string The upgrade */
    private const UPGRADE = __DIR__ . '/../../scripts/database/upgrades/upgrade-00028.sql';

    /**
     * A copy of the user and setting tables, the user's as before the upgrade (api_key, its index on uuid), two accounts
     */
    #[Before]
    public function createCopy(): void
    {
        $db = Env::getDb();
        $db->exec('DROP DATABASE IF EXISTS ' . self::SCHEMA);
        $db->exec('CREATE DATABASE ' . self::SCHEMA);
        $db->exec('CREATE TABLE ' . self::SCHEMA . '.`user` LIKE team_happiness.`user`');
        $db->exec('CREATE TABLE ' . self::SCHEMA . '.setting LIKE team_happiness.setting');

        //--- Before the upgrade, whether the dev database had it or not
        if (!$this->hasColumn('api_key')) {
            $db->exec('ALTER TABLE ' . self::SCHEMA . '.`user`
                ADD COLUMN `api_key` VARCHAR(36) NOT NULL AFTER `hash`,
                ADD UNIQUE INDEX `api_key_UNIQUE` (`uuid` ASC)');
        }

        $db->exec('INSERT INTO ' . self::SCHEMA . ".`user` (user_id, uuid, email, firstname, lastname, hash, api_key)
            VALUES (1, 'u1', 'a@example.com', 'Ada', 'Lovelace', 'h', 'k1'),
                   (2, 'u2', 'b@example.com', 'Bob', 'Martin', 'h', 'k2')");
        $db->exec('INSERT INTO ' . self::SCHEMA . ".setting (domain, `key`, value) VALUES ('database', 'version', '27')");
    }

    /**
     * Drop the copy
     */
    #[After]
    public function dropCopy(): void
    {
        Env::getDb()->exec('DROP DATABASE IF EXISTS ' . self::SCHEMA);
    }

    #[Test]
    public function dropsTheColumnAndItsIndex(): void
    {
        $this->assertSame(['api_key_UNIQUE', 'uuid_UNIQUE'], $this->uuidIndexes(), 'Before: uuid indexed twice');

        self::runUpgrade();

        $this->assertFalse($this->hasColumn('api_key'));
        $this->assertSame(['uuid_UNIQUE'], $this->uuidIndexes());

        //--- The accounts kept, the uuid still unique
        $db = Env::getDb();
        $this->assertEquals(['u1', 'u2'], $db->query('SELECT uuid FROM ' . self::SCHEMA . '.`user` ORDER BY user_id')->fetchAll(\PDO::FETCH_COLUMN));
        try {
            $db->exec('INSERT INTO ' . self::SCHEMA . ".`user` (uuid, email, firstname, lastname, hash) VALUES ('u1', 'c@example.com', 'C', 'C', 'h')");
            $this->fail('A uuid twice');
        } catch (\PDOException $e) {
            $this->assertSame('23000', $e->getCode());
        }

        $this->assertEquals('28', $db->query('SELECT value FROM ' . self::SCHEMA . ".setting WHERE domain = 'database' AND `key` = 'version'")->fetchColumn());
    }

    /**
     * database.sql, a new install, and the upgrade's version are the same
     */
    #[Test]
    public function aNewInstallIsAtItsVersion(): void
    {
        $sql = (string) file_get_contents(__DIR__ . '/../../scripts/database/database.sql');

        $this->assertStringContainsString("('database', 'version', '28')", $sql);
        $this->assertStringNotContainsString('api_key', $sql);
    }

    /**
     * Run upgrade-00028.sql on the copy, statement by statement (as the mysql client does)
     */
    private static function runUpgrade(): void
    {
        $sql = str_replace('`team_happiness`', '`' . self::SCHEMA . '`', (string) file_get_contents(self::UPGRADE));
        $sql = (string) preg_replace('/^\s*--.*$/m', '', $sql);

        $db = Env::getDb();
        foreach ((array) preg_split('/;\s*\n/', $sql) as $statement) {
            if (trim((string) $statement) !== '') {
                $db->exec((string) $statement);
            }
        }
        $db->exec('USE team_happiness');
    }

    /**
     * Whether the copy's user table has the column
     */
    private function hasColumn(string $column): bool
    {
        $stmt = Env::getDb()->prepare("SELECT count(*) FROM information_schema.columns
            WHERE table_schema = :schema AND table_name = 'user' AND column_name = :column");
        $stmt->execute(['schema' => self::SCHEMA, 'column' => $column]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * The copy's indexes on uuid, by name
     *
     * @return string[]
     */
    private function uuidIndexes(): array
    {
        $stmt = Env::getDb()->prepare("SELECT index_name FROM information_schema.statistics
            WHERE table_schema = :schema AND table_name = 'user' AND column_name = 'uuid' ORDER BY index_name");
        $stmt->execute(['schema' => self::SCHEMA]);

        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }
}
