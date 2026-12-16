<?php
/**
 * Class SignInAttempts
 * @package Users
 */

declare(strict_types=1);

namespace Users;

use Core\Env;

/**
 * The failed sign-ins limited, per account and IP, per account, per IP, over a window (a password list tried against
 * an account, or an account list from one address); the forgotten password's emails, one per account every few minutes
 *
 * The account is the email tried, known or not (the answers can't tell an account exists), stored as its HMAC: an
 * address tried, often a typo of someone's, not readable. Kept a day.
 *
 * No lockout a stranger can cause: the limit per account and IP first; the account-wide one longer to reach and lifted
 * with the window (minutes, not a lock). A successful sign-in clears its account's failures from its IP.
 *
 * @package Users
 */
final class SignInAttempts
{
    /** The window the failures are counted over, in seconds */
    public const int WINDOW = 900;

    /** Failures in the window: an account from one IP */
    public const int PER_ACCOUNT_AND_IP = 5;

    /** Failures in the window: an account from any IP */
    public const int PER_ACCOUNT = 20;

    /** Failures in the window: from one IP, any account */
    public const int PER_IP = 50;

    /** Between two forgotten password's emails to an account, in seconds */
    public const int RESET_DELAY = 300;

    /** The attempts kept, in seconds */
    private const int KEPT = 86400;

    private const string SIGN_IN = 'sign-in';
    private const string RESET = 'reset';

    /**
     * @param \PDO $db
     */
    public function __construct(private readonly \PDO $db)
    {
    }

    /**
     * The seconds before a sign-in is allowed again: 0 when allowed
     *
     * @param string $email As typed
     * @param string|null $ip
     *
     * @return int
     */
    public function secondsBeforeSignIn(string $email, ?string $ip): int
    {
        $account = self::accountHash($email);
        $waits = [
            $this->secondsBefore('account_hash = :account AND ip <=> :ip', ['account' => $account, 'ip' => $ip], self::PER_ACCOUNT_AND_IP),
            $this->secondsBefore('account_hash = :account', ['account' => $account], self::PER_ACCOUNT),
        ];
        //--- An unknown IP (none forwarded): not limited as one, its account still
        if ($ip !== null) {
            $waits[] = $this->secondsBefore('ip = :ip', ['ip' => $ip], self::PER_IP);
        }

        return max($waits);
    }

    /**
     * A failed sign-in counted; the attempts older than a day purged
     *
     * @param string $email
     * @param string|null $ip
     */
    public function failed(string $email, ?string $ip): void
    {
        $this->add(self::SIGN_IN, $email, $ip);
        $this->db->exec('DELETE FROM auth_attempt WHERE created_on < NOW() - INTERVAL ' . self::KEPT . ' SECOND');
    }

    /**
     * A successful sign-in: its account's failures from its IP cleared (the account-wide ones kept)
     *
     * @param string $email
     * @param string|null $ip
     */
    public function succeeded(string $email, ?string $ip): void
    {
        $this->db->prepare("DELETE FROM auth_attempt WHERE kind = '" . self::SIGN_IN . "' AND account_hash = :account AND ip <=> :ip")
            ->execute(['account' => self::accountHash($email), 'ip' => $ip]);
    }

    /**
     * The seconds before a forgotten password's email can go to this account again: 0 when it can
     *
     * @param string $email
     *
     * @return int
     */
    public function secondsBeforeReset(string $email): int
    {
        $stmt = $this->db->prepare('SELECT TIMESTAMPDIFF(SECOND, NOW(), MAX(created_on) + INTERVAL ' . self::RESET_DELAY . " SECOND)
            FROM auth_attempt WHERE kind = '" . self::RESET . "' AND account_hash = :account");
        $stmt->execute(['account' => self::accountHash($email)]);

        return max(0, (int) $stmt->fetchColumn());
    }

    /**
     * A forgotten password's email sent to this account
     *
     * @param string $email
     * @param string|null $ip
     */
    public function resetSent(string $email, ?string $ip): void
    {
        $this->add(self::RESET, $email, $ip);
    }

    /**
     * An account's attempts deleted, with the account (Deletion): its failed sign-ins and its forgotten password's
     * emails, from any IP
     *
     * @param string $email
     */
    public function forget(string $email): void
    {
        $this->db->prepare('DELETE FROM auth_attempt WHERE account_hash = :account')
            ->execute(['account' => self::accountHash($email)]);
    }

    /**
     * An account: its email's HMAC (the pepper's key), trimmed, lower case (the emails compared without case)
     *
     * @param string $email
     *
     * @return string
     */
    private static function accountHash(#[\SensitiveParameter] string $email): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($email)), Env::getPwdPepper());
    }

    /**
     * @param string $kind
     * @param string $email
     * @param string|null $ip
     */
    private function add(string $kind, string $email, ?string $ip): void
    {
        $this->db->prepare('INSERT INTO auth_attempt (kind, account_hash, ip) VALUES (:kind, :account, :ip)')
            ->execute(['kind' => $kind, 'account' => self::accountHash($email), 'ip' => $ip]);
    }

    /**
     * The seconds before the failures matching $where fall under $limit in the window: the limit-th latest's age
     *
     * @param string $where
     * @param array<string, string|null> $params
     * @param int $limit
     *
     * @return int 0 when under the limit
     */
    private function secondsBefore(string $where, array $params, int $limit): int
    {
        $stmt = $this->db->prepare('SELECT TIMESTAMPDIFF(SECOND, NOW(), created_on + INTERVAL ' . self::WINDOW . " SECOND)
            FROM auth_attempt
            WHERE kind = '" . self::SIGN_IN . "' AND $where AND created_on > NOW() - INTERVAL " . self::WINDOW . ' SECOND
            ORDER BY created_on DESC LIMIT 1 OFFSET ' . ($limit - 1));
        $stmt->execute($params);
        $seconds = $stmt->fetchColumn();

        return $seconds === false ? 0 : max(1, (int) $seconds);
    }
}
