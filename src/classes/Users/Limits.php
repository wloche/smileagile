<?php
/**
 * Class Limits
 *
 * @package Users
 */

declare(strict_types=1);

namespace Users;

use Core\Exception\TooManyRequests;

/**
 * Class Limits
 *
 * What an account can create, so that a script can't fill the database nor the pictures' bucket:
 * - per day (every account): DAILY teams, surveys and pictures uploaded (`user_daily_count`, by the server's date)
 * - an auto-activated account until an administrator confirms it ({@see Activation}): TEAMS_UNTIL_CONFIRMED teams
 * The users' administrators, who activate and confirm the accounts, have no daily limits.
 *
 * @package Users
 */
final class Limits
{
    /** @var string An action counted per day: a team created */
    public const TEAM = 'team';

    /** @var string An action counted per day: a survey created */
    public const SURVEY = 'survey';

    /** @var string An action counted per day: a team's picture uploaded */
    public const PICTURE = 'picture';

    /** @var array<string, int> The actions' daily limits */
    public const DAILY = [self::TEAM => 6, self::SURVEY => 30, self::PICTURE => 10];

    /** @var int The teams an auto-activated account can own until an administrator confirms it */
    public const TEAMS_UNTIL_CONFIRMED = 3;

    private \PDO $db;

    /**
     * @param \PDO $db
     */
    public function __construct(\PDO $db)
    {
        $this->db = $db;
    }

    /**
     * One more action today for the user, refused over its daily limit (not counted for a users' administrator)
     *
     * @param int $userId
     * @param string $action {@see self::DAILY}
     *
     * @throws TooManyRequests The day's limit reached
     */
    public function consume(int $userId, string $action): void
    {
        $this->check($userId, $action);
        $this->count($userId, $action);
    }

    /**
     * Refused over the day's limit, not counted yet: the action may still fail (f.e. a survey's name taken), then
     * {@see count()} once done
     *
     * @param int $userId
     * @param string $action {@see self::DAILY}
     *
     * @throws TooManyRequests The day's limit reached
     */
    public function check(int $userId, string $action): void
    {
        if ($this->isAdministrator($userId)) {
            return;
        }

        $limit = self::DAILY[$action];
        if ($this->getTodayCount($userId, $action) >= $limit) {
            throw new TooManyRequests("Daily limit reached: $limit {$action}s a day, retry tomorrow");
        }
    }

    /**
     * One more action done today (not counted for a users' administrator)
     *
     * @param int $userId
     * @param string $action {@see self::DAILY}
     */
    public function count(int $userId, string $action): void
    {
        if ($this->isAdministrator($userId)) {
            return;
        }

        $this->db->prepare('insert into user_daily_count (user_id, action, day, count) values (:user_id, :action, CURDATE(), 1)
            on duplicate key update count = count + 1')->execute(['user_id' => $userId, 'action' => $action]);
    }

    /**
     * A new team: an auto-activated account awaiting its confirmation owns TEAMS_UNTIL_CONFIRMED teams at most
     *
     * @param Entity $user
     *
     * @throws TooManyRequests The quota reached, until an administrator confirms the account (a limit, as the daily ones)
     */
    public function checkTeamsQuota(Entity $user): void
    {
        if ($this->isOverTeamsQuota($user)) {
            throw new TooManyRequests(sprintf('A new account owns %d teams at most until an administrator confirms it', self::TEAMS_UNTIL_CONFIRMED));
        }
    }

    /**
     * The limits the user has reached, for the pages to say it and disable their buttons (My teams)
     *
     * @param Entity $user
     *
     * @return array<string, string> By action (TEAM, SURVEY): why, 'quota' (until confirmed) or 'daily'
     */
    public function getReached(Entity $user): array
    {
        $reached = [];
        if ($this->isOverTeamsQuota($user)) {
            $reached[self::TEAM] = 'quota';
        }
        if (!$this->isAdministrator($user->getId())) {
            foreach ([self::TEAM, self::SURVEY] as $action) {
                if (!isset($reached[$action]) && $this->getTodayCount($user->getId(), $action) >= self::DAILY[$action]) {
                    $reached[$action] = 'daily';
                }
            }
        }

        return $reached;
    }

    /**
     * An auto-activated account awaiting its confirmation, owning TEAMS_UNTIL_CONFIRMED teams already
     *
     * @param Entity $user
     *
     * @return bool
     */
    private function isOverTeamsQuota(Entity $user): bool
    {
        if (!$user->isAwaitingConfirmation()) {
            return false;
        }
        $stmt = $this->db->prepare("select count(*) from ownership where user_id = :user_id and resource = 'teams'");
        $stmt->execute(['user_id' => $user->getId()]);

        return (int) $stmt->fetchColumn() >= self::TEAMS_UNTIL_CONFIRMED;
    }

    /**
     * A users' administrator: no daily limits
     *
     * @param int $userId
     *
     * @return bool
     */
    private function isAdministrator(int $userId): bool
    {
        return (new \Roles\Mapper($this->db))->getByUserId($userId)->has(\Auth\Acl::ROLE_USERS_ADMIN);
    }

    /**
     * @param int $userId
     * @param string $action
     *
     * @return int Today's count of the action
     */
    private function getTodayCount(int $userId, string $action): int
    {
        $stmt = $this->db->prepare('select count from user_daily_count where user_id = :user_id and action = :action and day = CURDATE()');
        $stmt->execute(['user_id' => $userId, 'action' => $action]);

        return (int) $stmt->fetchColumn();
    }

}
