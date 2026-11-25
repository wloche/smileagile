<?php
/**
 * Class Listing
 *
 * @package Users
 */

declare(strict_types=1);

namespace Users;

/**
 * Class Listing
 *
 * The users' administration page: the users in tabs, the one needing an action first, a search; each row with what an
 * administrator decides on (its roles, how it signs in, what it owns), in a query each, not one per user.
 *
 * The tabs:
 * - pending: its email confirmed, never activated (an administrator activating or deactivating sets `validated_on`)
 * - to-confirm: auto-activated, not confirmed yet ({@see Activation})
 * - active: the others active
 * - inactive: its email not confirmed, or deactivated
 *
 * @package Users
 */
final class Listing
{
    public const string PENDING = 'pending';
    public const string TO_CONFIRM = 'to-confirm';
    public const string ACTIVE = 'active';
    public const string INACTIVE = 'inactive';

    /** The tabs, in their order */
    public const array TABS = [self::PENDING, self::TO_CONFIRM, self::ACTIVE, self::INACTIVE];

    /**
     * @param \PDO $db
     */
    public function __construct(private readonly \PDO $db)
    {
    }

    /**
     * A user's tab
     *
     * @param Entity $user
     *
     * @return string {@see TABS}
     */
    public static function tabOf(Entity $user): string
    {
        if ($user->getIsActive()) {
            return $user->isAwaitingConfirmation() ? self::TO_CONFIRM : self::ACTIVE;
        }

        return $user->getIsEmailValidated() && $user->getValidatedOn() === '' ? self::PENDING : self::INACTIVE;
    }

    /**
     * A user found by a search: its names, its email (its domain with it), case insensitive; an empty search, everyone
     *
     * @param Entity $user
     * @param string $search
     *
     * @return bool
     */
    public static function matches(Entity $user, string $search): bool
    {
        $search = mb_strtolower(trim($search));
        if ($search === '') {
            return true;
        }
        $text = mb_strtolower(implode(' ', [$user->getFirstName(), $user->getMiddleName(), $user->getLastName(), $user->getEmail()]));

        return str_contains($text, $search);
    }

    /**
     * The users found, in tabs: a tab's rows, each tab's count (the search's)
     *
     * @param Entities $users Every user
     * @param string|null $tab Asked for: else the pending ones when some are, the ones to confirm, the active ones
     * @param string $search
     *
     * @return array{tab: string, counts: array<string, int>, rows: list<array{user: Entity, roles: list<string>, providers: list<string>, teams: int, organizations: int}>}
     */
    public function list(Entities $users, ?string $tab, string $search): array
    {
        $byTab = array_fill_keys(self::TABS, []);
        /* @var $user Entity */
        foreach ($users as $user) {
            if (self::matches($user, $search)) {
                $byTab[self::tabOf($user)][] = $user;
            }
        }
        $counts = array_map('count', $byTab);

        if (!in_array($tab, self::TABS, true)) {
            $tab = $counts[self::PENDING] ? self::PENDING : ($counts[self::TO_CONFIRM] ? self::TO_CONFIRM : self::ACTIVE);
        }

        //--- The ones waiting the longest first; the active ones, the last signed in first
        $shown = $byTab[$tab];
        usort($shown, match ($tab) {
            self::PENDING, self::TO_CONFIRM => fn (Entity $a, Entity $b) => [$a->getCreatedOn(), $a->getId()] <=> [$b->getCreatedOn(), $b->getId()],
            self::ACTIVE => fn (Entity $a, Entity $b) => [$b->getConnectedOn(), $b->getId()] <=> [$a->getConnectedOn(), $a->getId()],
            default => fn (Entity $a, Entity $b) => [$b->getCreatedOn(), $b->getId()] <=> [$a->getCreatedOn(), $a->getId()],
        });

        $ids = array_map(fn (Entity $user) => $user->getId(), $shown);
        $roles = $this->grouped('select user_id, role from role', $ids);
        $providers = $this->grouped('select user_id, provider from user_identity', $ids);
        $teams = $this->counted("select user_id, count(*) from ownership where resource = 'teams'", $ids);
        $organizations = $this->counted('select user_id, count(*) from organization', $ids);

        $rows = [];
        foreach ($shown as $user) {
            $rows[] = [
                'user'          => $user,
                'roles'         => $roles[$user->getId()] ?? [],
                'providers'     => $providers[$user->getId()] ?? [],
                'teams'         => $teams[$user->getId()] ?? 0,
                'organizations' => $organizations[$user->getId()] ?? 0,
            ];
        }

        return ['tab' => $tab, 'counts' => $counts, 'rows' => $rows];
    }

    /**
     * A column's values by user, for some users: a query
     *
     * @param string $select `select user_id, <a column> from <a table>`
     * @param list<int> $ids
     *
     * @return array<int, list<string>>
     */
    private function grouped(string $select, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $stmt = $this->db->prepare($select . ' where user_id in (' . implode(',', array_fill(0, count($ids), '?')) . ') order by 2');
        $stmt->execute($ids);

        $grouped = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_NUM) as [$userId, $value]) {
            $grouped[(int) $userId][] = (string) $value;
        }

        return $grouped;
    }

    /**
     * A count by user, for some users: a query
     *
     * @param string $select `select user_id, count(*) from <a table>`, its own `where` if any
     * @param list<int> $ids
     *
     * @return array<int, int>
     */
    private function counted(string $select, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $where = str_contains($select, ' where ') ? ' and ' : ' where ';
        $stmt = $this->db->prepare($select . $where . 'user_id in (' . implode(',', array_fill(0, count($ids), '?')) . ') group by user_id');
        $stmt->execute($ids);

        $counts = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_NUM) as [$userId, $count]) {
            $counts[(int) $userId] = (int) $count;
        }

        return $counts;
    }

}
