<?php
/**
 * Class Exception
 *
 * @package SocialLogin
 */
declare(strict_types=1);

namespace SocialLogin;

/**
 * Class Exception
 *
 * A social login that failed: its reason, one of the constants, tells the user what happened (the details only go to
 * the logs)
 *
 * @package SocialLogin
 */
class Exception extends \RuntimeException
{

    /** @var string The flow expired or was tampered with: state, nonce, cookie */
    public const FAILED = 'failed';
    /** @var string The user cancelled at the provider */
    public const CANCELLED = 'cancelled';
    /** @var string No email from the provider */
    public const EMAIL_MISSING = 'email_missing';
    /** @var string The provider doesn't assert the email: no sign-up with it */
    public const EMAIL_UNVERIFIED = 'email_unverified';
    /** @var string An account has this email, and the provider doesn't assert it: the user links from My Profile */
    public const ACCOUNT_EXISTS = 'account_exists';
    /** @var string This provider's account is linked to another SmileAgile account */
    public const LINKED_ELSEWHERE = 'linked_elsewhere';
    /** @var string The user has another account of this provider linked already */
    public const ALREADY_LINKED = 'already_linked';

    /** @var string[] All the reasons */
    public const REASONS = [
        self::FAILED, self::CANCELLED, self::EMAIL_MISSING, self::EMAIL_UNVERIFIED, self::ACCOUNT_EXISTS,
        self::LINKED_ELSEWHERE, self::ALREADY_LINKED,
    ];

    /** @var string One of the constants */
    private $reason;

    /**
     * @param string $reason One of the constants
     * @param string $details For the logs
     * @param \Throwable|null $previous
     */
    public function __construct(string $reason, string $details = '', ?\Throwable $previous = null)
    {
        parent::__construct($details !== '' ? $details : $reason, 0, $previous);
        $this->reason = $reason;
    }

    /**
     * @return string One of the constants
     */
    public function getReason(): string
    {
        return $this->reason;
    }

}
