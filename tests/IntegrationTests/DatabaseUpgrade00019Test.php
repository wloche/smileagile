<?php
/**
 * Class DatabaseUpgrade00019Test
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
 * Class DatabaseUpgrade00019Test
 *
 * `upgrade-00019.sql` on a latin1 copy of the tables, as production was: the text stored as raw UTF-8 bytes (shown
 * double-encoded since PHP 8.4) is repaired, the real latin1 accents are kept, the database is utf8mb4 after, and a
 * second run changes nothing (as on a database already utf8mb4).
 *
 * @package Tests\IntegrationTests
 */
class DatabaseUpgrade00019Test extends IntegrationTest
{

    /** @var string The latin1 copy */
    private const SCHEMA = 'team_happiness_upgrade_00019';

    /** @var string The upgrade */
    private const UPGRADE = __DIR__ . '/../../scripts/database/upgrades/upgrade-00019.sql';

    /**
     * A latin1 copy of the tables (no foreign keys: CREATE TABLE … LIKE doesn't copy them), with production-like rows
     */
    #[Before]
    public function createLatin1Copy(): void
    {
        $db = Env::getDb();
        $db->exec('DROP DATABASE IF EXISTS ' . self::SCHEMA);
        $db->exec('CREATE DATABASE ' . self::SCHEMA . ' CHARACTER SET latin1 COLLATE latin1_swedish_ci');

        //--- The tables of the upgrade's time: the ones it converts (the later ones are created utf8mb4)
        preg_match_all('/^ALTER TABLE `([a-z_]+)` CONVERT TO/m', (string) file_get_contents(self::UPGRADE), $matches);
        $tables = $matches[1];
        $db->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $table) {
            $db->exec('CREATE TABLE ' . self::SCHEMA . ".`$table` LIKE team_happiness.`$table`");
            $db->exec('ALTER TABLE ' . self::SCHEMA . ".`$table` CONVERT TO CHARACTER SET latin1 COLLATE latin1_swedish_ci");
        }
        $db->exec('SET FOREIGN_KEY_CHECKS = 1');

        //--- Raw UTF-8 bytes in a latin1 column, as written through PHP 7's latin1 connection
        $raw = static fn (string $text): string => 'cast(0x' . bin2hex($text) . ' as char charset latin1)';
        $db->exec('INSERT INTO ' . self::SCHEMA . ".`user` (user_id, uuid, email, firstname, lastname, hash, api_key)
            VALUES (1, 'u1', 'a@example.com', " . $raw('Amélie') . ", 'Doe', 'h', 'k'),
                   (2, 'u2', 'b@example.com', 'Bob', " . $raw('Müller') . ", 'h', 'k')");
        $db->exec('INSERT INTO ' . self::SCHEMA . '.vote (vote_id, survey_id, happiness, comment) VALUES
            (1, 1, 3, ' . $raw('Привет, всё хорошо 😀') . "),
            (2, 1, 4, 'plain ASCII'),
            (3, 1, 2, NULL)");

        //--- A real latin1 accent, as written through PHP 8.4's utf8mb4 connection (MySQL converts it to latin1)
        $db->prepare('INSERT INTO ' . self::SCHEMA . '.vote (vote_id, survey_id, happiness, comment) VALUES (4, 1, 5, :comment)')
            ->execute(['comment' => 'Très bien, l’équipe']);
    }

    /**
     * Drop the copy
     */
    #[After]
    public function dropLatin1Copy(): void
    {
        Env::getDb()->exec('DROP DATABASE IF EXISTS ' . self::SCHEMA);
    }

    /**
     * Before: the raw UTF-8 rows read double-encoded, as in production since PHP 8.4. After: everything readable
     */
    #[Test]
    public function repairsAndConverts(): void
    {
        $this->assertEquals('AmÃ©lie', $this->value('`user`', 'firstname', 'user_id', 1), 'Before: double-encoded');

        self::runUpgrade();

        $this->assertEquals('Amélie', $this->value('`user`', 'firstname', 'user_id', 1));
        $this->assertEquals('Müller', $this->value('`user`', 'lastname', 'user_id', 2));
        $this->assertEquals('Привет, всё хорошо 😀', $this->value('vote', 'comment', 'vote_id', 1), 'Cyrillic and emoji, from raw bytes');
        $this->assertEquals('plain ASCII', $this->value('vote', 'comment', 'vote_id', 2));
        $this->assertNull($this->value('vote', 'comment', 'vote_id', 3));
        $this->assertEquals('Très bien, l’équipe', $this->value('vote', 'comment', 'vote_id', 4), 'A real latin1 accent: kept');

        //--- utf8mb4 everywhere, the work table gone
        $db = Env::getDb();
        $this->assertEquals(['utf8mb4_unicode_ci'], $db->query("select distinct table_collation from information_schema.tables where table_schema = '" . self::SCHEMA . "'")->fetchAll(\PDO::FETCH_COLUMN));
        $this->assertEquals(['utf8mb4'], $db->query("select distinct character_set_name from information_schema.columns where table_schema = '" . self::SCHEMA . "' and character_set_name is not null")->fetchAll(\PDO::FETCH_COLUMN));
        $this->assertEquals('utf8mb4', $db->query("select default_character_set_name from information_schema.schemata where schema_name = '" . self::SCHEMA . "'")->fetchColumn());

        //--- What latin1 couldn't hold is now saved
        $db->prepare('UPDATE ' . self::SCHEMA . '.vote SET comment = :comment WHERE vote_id = 2')->execute(['comment' => 'नमस्ते, Здраво 🎉']);
        $this->assertEquals('नमस्ते, Здраво 🎉', $this->value('vote', 'comment', 'vote_id', 2));
    }

    /**
     * A second run (or a run on a database already utf8mb4, as dev) changes nothing: the correct accents are not
     * "repaired" twice
     */
    #[Test]
    public function secondRunChangesNothing(): void
    {
        self::runUpgrade();
        self::runUpgrade();

        $this->assertEquals('Amélie', $this->value('`user`', 'firstname', 'user_id', 1));
        $this->assertEquals('Très bien, l’équipe', $this->value('vote', 'comment', 'vote_id', 4));
        $this->assertEquals('Привет, всё хорошо 😀', $this->value('vote', 'comment', 'vote_id', 1));
    }

    /**
     * Run upgrade-00019.sql on the copy, statement by statement (as the mysql client does)
     */
    private static function runUpgrade(): void
    {
        $sql = str_replace('`team_happiness`', '`' . self::SCHEMA . '`', (string) file_get_contents(self::UPGRADE));
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);

        $db = Env::getDb();
        foreach (preg_split('/;\s*\n/', $sql) as $statement) {
            if (trim($statement) !== '') {
                $db->exec($statement);
            }
        }
        $db->exec('USE team_happiness');
    }

    /**
     * A value of the copy
     *
     * @param string $table
     * @param string $column
     * @param string $key
     * @param int $id
     *
     * @return string|null
     */
    private function value(string $table, string $column, string $key, int $id): ?string
    {
        $stmt = Env::getDb()->prepare('SELECT `' . $column . '` FROM ' . self::SCHEMA . ".$table WHERE `$key` = :id");
        $stmt->execute(['id' => $id]);
        $value = $stmt->fetchColumn();

        return $value === false ? null : $value;
    }

}
