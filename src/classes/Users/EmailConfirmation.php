<?php
/**
 * Class EmailConfirmation
 * @package Users
 */

declare(strict_types=1);

namespace Users;

/**
 * The email confirmation's link: a token per sending, in the email only (its SHA-256 stored), single use, valid for
 * a week; a new sending (Resend) replaces the previous one
 *
 * The links sent before the tokens (the account's UUID): valid a week after the account's creation, while no token was
 * sent.
 *
 * @package Users
 */
final class EmailConfirmation
{
    /** A link's validity, in days */
    public const int DAYS = 7;

    /** Between two sendings, in seconds: Resend waits as long */
    public const int RESEND_DELAY = 300;

    /**
     * @param \PDO $db
     */
    public function __construct(private readonly \PDO $db)
    {
    }

    /**
     * A new link's token: the previous one no longer valid
     *
     * @param int $userId
     *
     * @return string The token, for the email only
     */
    public function issue(int $userId): string
    {
        $token = self::newToken();
        $this->store($userId, $token);

        return $token;
    }

    /**
     * A new link's token, not stored yet (store(), once its email is sent)
     *
     * @return string
     */
    public static function newToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * A link's token stored: valid from now, the previous one no longer
     *
     * @param int $userId
     * @param string $token
     */
    public function store(int $userId, #[\SensitiveParameter] string $token): void
    {
        $this->db->prepare('REPLACE INTO email_confirmation (user_id, token_hash, sent_on) VALUES (:user_id, :hash, NOW())')
            ->execute(['user_id' => $userId, 'hash' => hash('sha256', $token)]);
    }

    /**
     * Is it the account's link, not expired?
     *
     * @param Entity $user
     * @param string $token
     *
     * @return bool
     */
    public function isValid(Entity $user, string $token): bool
    {
        if ($token === '') {
            return false;
        }

        $stmt = $this->db->prepare('SELECT token_hash, sent_on >= NOW() - INTERVAL ' . self::DAYS . ' DAY AS fresh
            FROM email_confirmation WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $user->getId()]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($row) {
            return (bool) $row['fresh'] && hash_equals($row['token_hash'], hash('sha256', $token));
        }

        //--- A link sent before the tokens
        return hash_equals($user->getUuid(), $token) && $this->isLegacy($user);
    }

    /**
     * A link sent before the tokens, still valid: no token sent, the account created less than a week ago
     *
     * @param Entity $user
     *
     * @return bool
     */
    public function isLegacy(Entity $user): bool
    {
        $stmt = $this->db->prepare('SELECT u.created_on >= NOW() - INTERVAL ' . self::DAYS . ' DAY
            FROM user u LEFT JOIN email_confirmation c ON c.user_id = u.user_id
            WHERE u.user_id = :user_id AND c.user_id IS NULL');
        $stmt->execute(['user_id' => $user->getId()]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * The link used: no longer valid
     *
     * @param int $userId
     */
    public function consume(int $userId): void
    {
        $this->db->prepare('DELETE FROM email_confirmation WHERE user_id = :user_id')->execute(['user_id' => $userId]);
    }

    /**
     * Before a new sending, in seconds (0: now)
     *
     * @param int $userId
     *
     * @return int
     */
    public function secondsBeforeResend(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT TIMESTAMPDIFF(SECOND, NOW(), sent_on + INTERVAL ' . self::RESEND_DELAY . ' SECOND)
            FROM email_confirmation WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);

        return max(0, (int) $stmt->fetchColumn());
    }
}
