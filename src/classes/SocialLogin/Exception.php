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

    /** The flow expired or was tampered with: state, nonce, cookie */
    public const string FAILED = 'failed';
    /** The user cancelled at the provider */
    public const string CANCELLED = 'cancelled';
    /** No email from the provider */
    public const string EMAIL_MISSING = 'email_missing';
    /** The provider doesn't assert the email: no sign-up with it */
    public const string EMAIL_UNVERIFIED = 'email_unverified';
    /** An account has this email, and the provider doesn't assert it: the user links from My Profile */
    public const string ACCOUNT_EXISTS = 'account_exists';
    /** This provider's account is linked to another SmileAgile account */
    public const string LINKED_ELSEWHERE = 'linked_elsewhere';
    /** The user has another account of this provider linked already */
    public const string ALREADY_LINKED = 'already_linked';

    /** @var string[] All the reasons */
    public const array REASONS = [
        self::FAILED, self::CANCELLED, self::EMAIL_MISSING, self::EMAIL_UNVERIFIED, self::ACCOUNT_EXISTS,
        self::LINKED_ELSEWHERE, self::ALREADY_LINKED,
    ];


    /**
     * @param string $reason One of the constants
     * @param string $details For the logs
     * @param \Throwable|null $previous
     */
    public function __construct(private readonly string $reason, string $details = '', ?\Throwable $previous = null)
    {
        parent::__construct($details !== '' ? $details : $reason, 0, $previous);
    }

    /**
     * @return string One of the constants
     */
    public function getReason(): string
    {
        return $this->reason;
    }

}
