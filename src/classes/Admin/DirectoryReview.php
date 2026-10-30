<?php
/**
 * Class DirectoryReview
 *
 * @package Admin
 */
declare(strict_types=1);

namespace Admin;

use PDO;

/**
 * Class DirectoryReview
 *
 * The directory reviewer's sample data (Anthropic's software directory): its account and its copy of the demo
 * department, built by datatest_organization_directory-review.sql. Its state, for the site administrators, and its
 * reset: the same script, replayed a statement at a time (an error stops it), never a copy of its SQL.
 *
 * @package Admin
 */
class DirectoryReview
{

    /** @var string The script: the account (created once), the copy (deleted, then copied again from the demo) */
    public const SCRIPT = __DIR__ . '/../../../scripts/database/datatest_organization_directory-review.sql';

    /** @var string The reviewer's account, as the script creates it */
    public const EMAIL = 'smileagile.io+directory-review@gmail.com';

    /** @var string The copy's uuids: the demo's, `demo0` turned into `demo1` */
    public const PREFIX = 'demo1';

    /**
     * @param PDO $db
     */
    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * Replay the script: the copy back to the demo's, what the reviewer added to it gone; the account kept
     *
     * @throws \PDOException A statement in error: the next ones not run (a replay starts over)
     */
    public function reset(): void
    {
        $sql = preg_replace('/^--.*$/m', '', (string) file_get_contents(self::SCRIPT));
        foreach (preg_split('/;\s*\n/', $sql) as $statement) {
            if (trim($statement) !== '') {
                $this->db->exec($statement);
            }
        }
    }

    /**
     * The account and its copy: when the reviewer last signed in and used an AI assistant (its tokens, the OAuth
     * connections' included), the copy's surveys and the ones added since its reset
     *
     * @return array{user_id: int|null, email: string, connected_on: string|null, last_mcp_use: string|null, teams: int, surveys: int, added_surveys: int}
     */
    public function status(): array
    {
        $stmt = $this->db->prepare('SELECT u.user_id, u.connected_on,
                (SELECT max(a.last_used_on) FROM api_token a WHERE a.user_id = u.user_id) last_mcp_use
            FROM user u WHERE u.email = :email');
        $stmt->execute(['email' => self::EMAIL]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['user_id' => null, 'connected_on' => null, 'last_mcp_use' => null];

        $stmt = $this->db->prepare("SELECT count(DISTINCT t.team_id) teams, count(s.survey_id) surveys,
                count(CASE WHEN s.uuid NOT LIKE :survey_prefix THEN 1 END) added_surveys
            FROM team t LEFT JOIN survey s ON s.team_id = t.team_id
            WHERE t.uuid LIKE :team_prefix");
        $stmt->execute(['survey_prefix' => self::PREFIX . '%', 'team_prefix' => self::PREFIX . '%']);
        $copy = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'user_id'       => $user['user_id'] === null ? null : (int) $user['user_id'],
            'email'         => self::EMAIL,
            'connected_on'  => $user['connected_on'],
            'last_mcp_use'  => $user['last_mcp_use'],
            'teams'         => (int) $copy['teams'],
            'surveys'       => (int) $copy['surveys'],
            'added_surveys' => (int) $copy['added_surveys'],
        ];
    }

}
