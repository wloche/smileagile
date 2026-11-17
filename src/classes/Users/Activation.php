<?php
/**
 * Class Activation
 *
 * @package Users
 */

declare(strict_types=1);

namespace Users;

/**
 * Class Activation
 *
 * Activated at once, as a Scrum Master, a provider's sign-up (its email verified by the provider):
 * - a Google Workspace account: a company's (the ID token's `hd`, the hosted domain, is the email's domain, not a
 *   public one)
 * - from an AI assistant's connection: signing up while authorizing it (the OAuth authorization, back once signed
 *   in), so that its first connection works. A weak signal (anyone can start an authorization): the guardrails below
 *   hold it
 * Every other account waits for an administrator, as before (an email and a password: always).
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

    /** @var string The OAuth authorization (an AI assistant's connection): a sign-up going back to it, from an assistant */
    public const AUTHORIZATION_PATH = '/oauth/authorize';

    private \PDO $db;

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
     * A sign-up from an AI assistant's connection: once signed in, back to the OAuth authorization
     *
     * @param string|null $backUri Where the sign-up goes back to, checked ({@see \SocialLogin\ViewsController::backUri()})
     *
     * @return bool
     */
    public static function isAiAssistantSignUp(?string $backUri): bool
    {
        return $backUri !== null && parse_url($backUri, PHP_URL_PATH) === self::AUTHORIZATION_PATH;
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
