<?php
/**
 * Class Deletion
 *
 * @package Users
 */
declare(strict_types=1);

namespace Users;

/**
 * Class Deletion
 *
 * Delete an account, whoever asks (the user from My Profile, or an admin): nothing is left about the user.
 * - The teams and organizations the user owns:
 *   - with other owners: only this user's ownership goes; the team (organization) is handed to another owner
 *   - this user only: deleted with their content ({@see \Teams\Mapper::delete()}, {@see \Organizations\Mapper::delete()})
 * - The messages the user wrote as an administrator stay, without their author
 * - Everything else referencing the user goes ({@see self::USER_REFERENCES})
 *
 * All or nothing, in one transaction; the team pictures are deleted once committed.
 *
 * @package Users
 */
final class Deletion
{

    /**
     * @var string[] Every table referencing a user, and what the deletion does with it. A new one needs its rule here,
     *               and in {@see self::delete()} (a test compares with the database)
     */
    public const array USER_REFERENCES = [
        'api_token'      => 'deleted (cascade), with its OAuth codes and tokens',
        'mcp_access_log' => 'deleted (cascade)',
        'user_identity'  => 'deleted (cascade)',
        'user_daily_count' => 'deleted (cascade)',
        'role'           => 'deleted',
        'ownership'      => 'deleted',
        'team'           => 'handed to another owner, or deleted with its content',
        'organization'   => 'handed to another owner, or deleted with its content',
        'message'        => 'kept, without its author',
        'oauth_client'   => 'kept, without its creator (set null: a confidential client created by an administrator)',
        'message_user'   => 'deleted',
        'token'          => 'kept, without its publisher (set null: a department\'s chart link then refused)',
    ];

    /**
     * @param \PDO $db
     */
    public function __construct(private \PDO $db)
    {
    }

    /**
     * What happens to the user's teams and organizations: shown before confirming, and applied by {@see self::delete()}
     *
     * @param int $userId
     *
     * @return array `teams` and `organizations`, each a list of [`id`, `name`, `owners` (the other owners' names: kept
     *               with them), `user_id`, `picture_name`]; no other owner: deleted
     */
    public function plan(int $userId): array
    {
        $teams = $this->owned(
            'SELECT t.team_id AS id, t.name, t.user_id, t.picture_name FROM team t
                WHERE t.user_id = :user_id
                   OR t.team_id IN (SELECT team_id FROM ownership WHERE user_id = :user_id AND team_id IS NOT NULL)
                ORDER BY t.name, t.team_id',
            'SELECT DISTINCT u.user_id, u.firstname, u.lastname FROM user u
                WHERE u.user_id <> :user_id
                  AND (u.user_id IN (SELECT user_id FROM ownership WHERE team_id = :id)
                       OR u.user_id = (SELECT user_id FROM team WHERE team_id = :id))
                ORDER BY u.user_id',
            $userId
        );

        $organizations = $this->owned(
            'SELECT o.organization_id AS id, o.name, o.user_id, NULL AS picture_name FROM organization o
                WHERE o.user_id = :user_id
                   OR o.organization_id IN (SELECT organization_id FROM ownership WHERE user_id = :user_id AND organization_id IS NOT NULL)
                ORDER BY o.name, o.organization_id',
            'SELECT DISTINCT u.user_id, u.firstname, u.lastname FROM user u
                WHERE u.user_id <> :user_id
                  AND (u.user_id IN (SELECT user_id FROM ownership WHERE organization_id = :id)
                       OR u.user_id = (SELECT user_id FROM organization WHERE organization_id = :id))
                ORDER BY u.user_id',
            $userId
        );

        return ['teams' => $teams, 'organizations' => $organizations];
    }

    /**
     * Delete the account
     *
     * @param Entity $user
     *
     * @return array Counts, for the log (no personal data): `teams_deleted`, `teams_kept`, `organizations_deleted`,
     *               `organizations_kept`
     *
     * @throws \Throwable Rolled back, nothing deleted
     */
    public function delete(Entity $user): array
    {
        $userId = $user->getId();
        $plan = $this->plan($userId);
        $counts = ['teams_deleted' => 0, 'teams_kept' => 0, 'organizations_deleted' => 0, 'organizations_kept' => 0];
        $pictures = [];

        $this->db->beginTransaction();
        try {
            $teams = new \Teams\Mapper($this->db);
            foreach ($plan['teams'] as $team) {
                if ($team['owners']) {
                    $this->handOver('team', 'team_id', $team, $userId);
                    $counts['teams_kept']++;
                } else {
                    $teams->delete($team['id'], true);
                    if ($team['picture_name']) {
                        $pictures[] = $team['picture_name'];
                    }
                    $counts['teams_deleted']++;
                }
            }

            $organizations = new \Organizations\Mapper($this->db);
            foreach ($plan['organizations'] as $organization) {
                if ($organization['owners']) {
                    $this->handOver('organization', 'organization_id', $organization, $userId);
                    $counts['organizations_kept']++;
                } else {
                    $organizations->delete($organization['id'], true);
                    $counts['organizations_deleted']++;
                }
            }

            foreach ([
                'DELETE FROM ownership WHERE user_id = :user_id',
                'UPDATE message SET owner_id = NULL WHERE owner_id = :user_id',
                'DELETE FROM message_user WHERE user_id = :user_id',
                'DELETE FROM role WHERE user_id = :user_id',
                //--- Cascade: api_token (OAuth codes and tokens), mcp_access_log, user_identity; set null: the chart links
                //--- they published (token.user_id: a department's then refused)
                'DELETE FROM user WHERE user_id = :user_id',
            ] as $sql) {
                $this->db->prepare($sql)->execute(['user_id' => $userId]);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        foreach ($pictures as $picture) {
            self::deletePicture($picture);
        }

        return $counts;
    }

    /**
     * Keep a team (organization) with its other owners: this user's ownership goes, and its `user_id` moves to another
     * owner if it was this user's
     *
     * @param string $table team, organization
     * @param string $key team_id, organization_id
     * @param array $owned
     * @param int $userId
     */
    private function handOver(string $table, string $key, array $owned, int $userId): void
    {
        $this->db->prepare("DELETE FROM ownership WHERE $key = :id AND user_id = :user_id")
            ->execute(['id' => $owned['id'], 'user_id' => $userId]);

        if ((int) $owned['user_id'] === $userId) {
            $this->db->prepare("UPDATE $table SET user_id = :owner_id WHERE $key = :id")
                ->execute(['id' => $owned['id'], 'owner_id' => $owned['owners'][0]['user_id']]);
        }
    }

    /**
     * The teams (organizations) the user owns, with their other owners
     *
     * @param string $ownedSql
     * @param string $ownersSql
     * @param int $userId
     *
     * @return array
     */
    private function owned(string $ownedSql, string $ownersSql, int $userId): array
    {
        $stmt = $this->db->prepare($ownedSql);
        $stmt->execute(['user_id' => $userId]);
        $owned = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $owners = $this->db->prepare($ownersSql);
        foreach ($owned as &$item) {
            $owners->execute(['user_id' => $userId, 'id' => $item['id']]);
            $item['id'] = (int) $item['id'];
            $item['owners'] = array_map(static fn (array $owner): array => [
                'user_id' => (int) $owner['user_id'],
                'name'    => trim($owner['firstname'] . ' ' . $owner['lastname']),
            ], $owners->fetchAll(\PDO::FETCH_ASSOC));
        }

        return $owned;
    }

    /**
     * Delete a team's picture, in its storage
     *
     * @param string $picture
     */
    private static function deletePicture(string $picture): void
    {
        //--- In its storage: S3 or the local folder (Teams\Pictures\Storages)
        \Teams\Pictures\Storages::forName($picture)?->delete($picture);
    }

}
