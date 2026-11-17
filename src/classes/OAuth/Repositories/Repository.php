<?php
/**
 * Class Repository
 *
 * @package OAuth\Repositories
 */

declare(strict_types=1);

namespace OAuth\Repositories;

use PDO;

/**
 * Class Repository
 *
 * Base of the OAuth repositories: the database, and the checks on the consent (`api_token`).
 *
 * @package OAuth\Repositories
 */
abstract class Repository
{

    /** @var PDO */
    protected $db;

    /**
     * @param PDO $db
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * A date for the database, in UTC as NOW()
     *
     * @param \DateTimeImmutable $date
     *
     * @return string
     */
    protected static function utc(\DateTimeImmutable $date): string
    {
        return $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /**
     * A code or token is revoked if unknown, revoked, or if its consent is revoked or expired
     *
     * @param string $table oauth_auth_code, oauth_access_token or oauth_refresh_token
     * @param string $identifier
     *
     * @return bool
     */
    protected function isRevoked(string $table, string $identifier): bool
    {
        //--- The consent's user must still be active (not deactivated by an admin)
        $stmt = $this->db->prepare("select t.revoked = 0 and a.revoked_on is null and a.expires_on > NOW() and u.is_active = 1
            from $table t join api_token a on a.api_token_id = t.api_token_id join user u on u.user_id = a.user_id
            where t.identifier = :identifier");
        $stmt->execute(['identifier' => $identifier]);

        return (string) $stmt->fetchColumn() !== '1';
    }

    /**
     * @param string $table
     * @param string $identifier
     */
    protected function revoke(string $table, string $identifier): void
    {
        $this->db->prepare("update $table set revoked = 1 where identifier = :identifier")->execute(['identifier' => $identifier]);
    }

}
