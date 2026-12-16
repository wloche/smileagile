<?php
/**
 * Class PasswordPolicy
 * @package Users
 */

declare(strict_types=1);

namespace Users;

use Core\Exception\BadRequest;
use ZxcvbnPhp\Zxcvbn;

/**
 * The rules a new password follows (the sign-up, the reset, an administrator's), along NIST SP 800-63B: a length and a
 * blocklist, no composition rule (every character accepted, spaces included) nor forced rotation. Applied when a
 * password is set, never at the sign-in: the existing ones are kept.
 *
 * The length in characters, not bytes; the blocklist offline (common-passwords.txt, nothing sent anywhere): the common
 * passwords long enough to pass the length, compared in lower case. Then how guessable it is (zxcvbn, its English
 * dictionaries and French ones, FrenchDictionaryMatch): a common password with a letter added, words or names joined,
 * a year, a keyboard walk, the email's pieces.
 *
 * @package Users
 */
final class PasswordPolicy
{
    /** Characters at least */
    public const int MIN_LENGTH = 12;

    /** Characters at most: a long passphrase welcome, a megabyte-long one refused before hashing */
    public const int MAX_LENGTH = 128;

    /** The rules, named in the refusal (the forms show their own text for each) */
    public const string RULE_MANDATORY = 'mandatory';
    public const string RULE_TOO_SHORT = 'too-short';
    public const string RULE_TOO_LONG = 'too-long';
    public const string RULE_COMMON = 'common';
    public const string RULE_PERSONAL = 'personal';
    public const string RULE_GUESSABLE = 'guessable';

    /** zxcvbn's score at least, of 0 to 4: 4, "very unguessable", 10^10 guesses or more (an offline attack's) */
    public const int MIN_SCORE = 4;

    /** The API's description of a new password (OpenAPI) */
    public const string DESCRIPTION = self::MIN_LENGTH . ' to ' . self::MAX_LENGTH . ' characters, any (spaces included); '
        . "not a common password, nor containing the account's email or the service's name, nor easy to guess (zxcvbn's "
        . 'score ' . self::MIN_SCORE . '). A refusal (400) names its rule: `' . self::RULE_TOO_SHORT . '`, `' . self::RULE_TOO_LONG
        . '`, `' . self::RULE_COMMON . '`, `' . self::RULE_PERSONAL . '`, `' . self::RULE_GUESSABLE . '`';

    /** The common passwords, MIN_LENGTH characters or more, in lower case (scripts/source/common-passwords.php) */
    public const string COMMON_FILE = __DIR__ . '/common-passwords.txt';

    /** An email's local part shorter than this: not looked for in the password (f.e. "jo", in many words) */
    private const int MIN_LOCAL_PART = 5;

    /** @var array<string, int>|null The common passwords, as keys, loaded once */
    private static ?array $common = null;

    /**
     * The password, if it follows the rules; else a 400 naming the rule broken
     *
     * @param mixed       $password The value sent
     * @param string|null $email    The account's email, if known: not in the password
     *
     * @return string
     * @throws BadRequest
     */
    public static function check(#[\SensitiveParameter] mixed $password, ?string $email = null): string
    {
        $rule = is_string($password) ? self::brokenRule($password, $email) : self::RULE_MANDATORY;
        if ($rule !== null) {
            throw new BadRequest(self::message($rule));
        }

        return $password;
    }

    /**
     * The first rule a password breaks
     *
     * @param string      $password
     * @param string|null $email
     *
     * @return string|null A RULE_*, null if none
     */
    public static function brokenRule(#[\SensitiveParameter] string $password, ?string $email = null): ?string
    {
        if ($password === '') {
            return self::RULE_MANDATORY;
        }
        if (!mb_check_encoding($password, 'UTF-8')) {
            return self::RULE_MANDATORY;
        }

        $length = mb_strlen($password);
        if ($length < self::MIN_LENGTH) {
            return self::RULE_TOO_SHORT;
        }
        if ($length > self::MAX_LENGTH) {
            return self::RULE_TOO_LONG;
        }

        $lower = mb_strtolower($password);
        if (isset(self::common()[$lower])) {
            return self::RULE_COMMON;
        }
        if (self::isPersonal($lower, $email)) {
            return self::RULE_PERSONAL;
        }
        if (self::score($password, $email) < self::MIN_SCORE) {
            return self::RULE_GUESSABLE;
        }

        return null;
    }

    /**
     * A rule's refusal: stable, its rule's name quoted for the forms
     *
     * @param string $rule
     *
     * @return string
     */
    public static function message(string $rule): string
    {
        return match ($rule) {
            self::RULE_TOO_SHORT => '"password" refused, rule "' . $rule . '": ' . self::MIN_LENGTH . ' characters at least',
            self::RULE_TOO_LONG  => '"password" refused, rule "' . $rule . '": ' . self::MAX_LENGTH . ' characters at most',
            self::RULE_COMMON    => '"password" refused, rule "' . $rule . '": a common password',
            self::RULE_PERSONAL  => '"password" refused, rule "' . $rule . '": it contains the email or the service\'s name',
            self::RULE_GUESSABLE => '"password" refused, rule "' . $rule . '": too easy to guess',
            default              => '"password" is mandatory, a text',
        };
    }

    /**
     * How guessable a password is: zxcvbn's score, 0 to 4, its English and French dictionaries, the email's pieces and
     * the service's name as the user's words
     *
     * @param string      $password
     * @param string|null $email
     *
     * @return int
     */
    public static function score(#[\SensitiveParameter] string $password, ?string $email = null): int
    {
        $email = mb_strtolower(trim((string) $email));
        $words = ['smileagile'];
        if ($email !== '') {
            $words = array_merge($words, [$email], preg_split('/[@._+-]+/', $email, -1, PREG_SPLIT_NO_EMPTY) ?: []);
        }

        return (int) (new Zxcvbn())->addMatcher(FrenchDictionaryMatch::class)->passwordStrength($password, $words)['score'];
    }

    /**
     * Does a password (in lower case) contain the account's email, its local part, or the service's name?
     *
     * @param string      $lower
     * @param string|null $email
     *
     * @return bool
     */
    private static function isPersonal(string $lower, ?string $email): bool
    {
        $words = ['smileagile'];
        $email = mb_strtolower(trim((string) $email));
        if ($email !== '') {
            $words[] = $email;
            $local = explode('@', $email)[0];
            if (mb_strlen($local) >= self::MIN_LOCAL_PART) {
                $words[] = $local;
            }
        }

        foreach ($words as $word) {
            if (str_contains($lower, $word)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, int> The common passwords, as keys
     */
    private static function common(): array
    {
        if (self::$common === null) {
            $lines = file(self::COMMON_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            self::$common = array_flip($lines === false ? [] : $lines);
        }

        return self::$common;
    }
}
