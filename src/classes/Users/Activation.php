<?php
/**
 * Class Activation
 *
 * @package Users
 */

namespace Users;

/**
 * Class Activation
 *
 * The Google Workspace sign-ups activated at once, as a Scrum Master: a company's account (the ID token's `hd`, the
 * hosted domain, is the email's domain, not a public one); every other account waits for an administrator, as before.
 * A surge of sign-ups (MAX_PER_HOUR auto-activations in the last hour, all users together) falls back to the
 * administrator: no IP address kept. An auto-activated account is limited until an administrator confirms it
 * ({@see Limits}).
 *
 * @package Users
 */
final class Activation
{
    /** @var int The auto-activations in the last hour beyond which the next sign-ups wait for an administrator */
    public const MAX_PER_HOUR = 10;

    /** @var string The role granted at the auto-activation, as an administrator would */
    public const ROLE = \Auth\Acl::ROLE_TEAMS_OWNER;

    /** @var \PDO */
    private $db;

    /**
     * @param \PDO $db
     */
    public function __construct(\PDO $db)
    {
        $this->db = $db;
    }

    /**
     * A Google Workspace account: the hosted domain (`hd`) is the email's domain, and it's not a public one
     *
     * @param array $claims The ID token's claims
     * @param string $email Its verified email
     *
     * @return bool
     */
    public static function isWorkspaceAccount(array $claims, string $email): bool
    {
        $hostedDomain = $claims['hd'] ?? null;
        $at = strrpos($email, '@');
        if (!is_string($hostedDomain) || $hostedDomain === '' || $at === false) {
            return false;
        }

        return strtolower($hostedDomain) === strtolower(substr($email, $at + 1))
            && !\Ownership\Rules::isRestrictedDomainNames($email);
    }

    /**
     * Too many auto-activations in the last hour: the next sign-ups wait for an administrator
     *
     * @return bool
     */
    public function isSurging(): bool
    {
        $stmt = $this->db->query('select count(*) from user where auto_activated_on > NOW() - INTERVAL 1 HOUR');

        return (int) $stmt->fetchColumn() >= self::MAX_PER_HOUR;
    }

    /**
     * Activate an account at once: active, its email validated, the Scrum Master's role
     *
     * @param Entity $user
     *
     * @return Entity The user, active
     */
    public function autoActivate(Entity $user): Entity
    {
        $this->db->prepare('update user set is_active = 1, is_email_validated = 1, auto_activated_on = NOW(),
                validated_on = COALESCE(validated_on, NOW()), updated_on = NOW()
            where user_id = :user_id')->execute(['user_id' => $user->getId()]);
        $this->db->prepare('insert ignore into role (user_id, role) values (:user_id, :role)')
            ->execute(['user_id' => $user->getId(), 'role' => self::ROLE]);

        return (new Mapper($this->db))->getById($user->getId());
    }

    /**
     * An administrator confirms an auto-activated account: its quota lifted ({@see Limits}); nothing for another one
     *
     * @param Entity $user
     *
     * @return bool Confirmed now
     */
    public function confirm(Entity $user): bool
    {
        $stmt = $this->db->prepare('update user set confirmed_on = NOW(), updated_on = NOW()
            where user_id = :user_id and auto_activated_on is not null and confirmed_on is null');
        $stmt->execute(['user_id' => $user->getId()]);

        return $stmt->rowCount() > 0;
    }

}
