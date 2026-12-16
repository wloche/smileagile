<?php
/**
 * Class PasswordPolicyTest
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Exception\BadRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;
use Users\PasswordPolicy;
use ZxcvbnPhp\Zxcvbn;

/**
 * The rules a new password follows (Users\PasswordPolicy): a length in characters, a blocklist, not the account's email
 * nor the service's name, not easy to guess (zxcvbn, its French dictionaries too); no composition rule
 *
 * @package Tests\UnitTests
 */
final class PasswordPolicyTest extends UnitTest
{
    private const string EMAIL = 'ada.lovelace@example.com';

    /** 128 characters, varied words: not easy to guess */
    private const string LONGEST = 'Seven amber kites drift over a quiet harbor while the old lighthouse keeper hums a tune about '
        . 'copper kettles and violet fog!!!!!';

    /**
     * @return array<string, array{string, string|null}> [password, the rule broken (null: accepted)]
     */
    public static function passwords(): array
    {
        return [
            'empty'                          => ['', PasswordPolicy::RULE_MANDATORY],
            'one character short'            => [str_repeat('x', PasswordPolicy::MIN_LENGTH - 1), PasswordPolicy::RULE_TOO_SHORT],
            'the minimum'                    => ['xkcd-9tz-q7r', null],
            'accents, counted as characters' => [str_repeat('é', PasswordPolicy::MIN_LENGTH - 1), PasswordPolicy::RULE_TOO_SHORT],
            'the maximum'                    => [self::LONGEST, null],
            'one character too long'         => [self::LONGEST . 'x', PasswordPolicy::RULE_TOO_LONG],
            'common'                         => ['password1234', PasswordPolicy::RULE_COMMON],
            'common, in another case'        => ['PASSWORD1234', PasswordPolicy::RULE_COMMON],
            'common, digits only'            => ['123456789012', PasswordPolicy::RULE_COMMON],
            'the email in it'                => ['my ' . self::EMAIL . ' key', PasswordPolicy::RULE_PERSONAL],
            "the email's local part in it"   => ['Ada.Lovelace rules 1843', PasswordPolicy::RULE_PERSONAL],
            "the service's name in it"       => ['I love SmileAgile!', PasswordPolicy::RULE_PERSONAL],
            'a passphrase, spaces, accents'  => ['élan vital à la plage', null],
            'no composition rule'            => ['all lower case words here', null],
            'a common one, a letter added'   => ['asecretpassword', PasswordPolicy::RULE_GUESSABLE],
            'a common one, a year added'     => ['secretpassword2026', PasswordPolicy::RULE_GUESSABLE],
            'l33t'                           => ['p@ssw0rd2026!', PasswordPolicy::RULE_GUESSABLE],
            'a repeat'                       => ['trustno1trustno1', PasswordPolicy::RULE_GUESSABLE],
            "the email's pieces"             => ['adalovelace1843', PasswordPolicy::RULE_GUESSABLE],
            'French, a common one'           => ['motdepasse2026', PasswordPolicy::RULE_GUESSABLE],
            'French, common words joined'    => ['jetaimemonamour', PasswordPolicy::RULE_GUESSABLE],
            'French, a keyboard and a year'  => ['azertyuiop2026', PasswordPolicy::RULE_GUESSABLE],
            'French, a passphrase'           => ['un vieux pont sur la rivière', null],
        ];
    }

    /**
     * A password: the rule it breaks, or none
     */
    #[Test]
    #[DataProvider('passwords')]
    public function aPassword(string $password, ?string $rule): void
    {
        $this->assertSame($rule, PasswordPolicy::brokenRule($password, self::EMAIL));
    }

    /**
     * @return array<string, array{string}> French passwords zxcvbn's English dictionaries alone accept
     */
    public static function frenchOnly(): array
    {
        return [
            'a phrase'           => ['bonjour mon amour'],
            'a wish'             => ['joyeux anniversaire'],
            'two words'          => ['les vacances'],
            'two words, accents' => ['tournesol jaune'],
            'words joined'       => ['jetaimetoujours'],
            'words joined, two'  => ['soleilcouchant'],
        ];
    }

    /**
     * The French dictionaries in use: a French password the English ones alone accept, refused as guessable
     */
    #[Test]
    #[DataProvider('frenchOnly')]
    public function aFrenchOnlyGuessablePassword(string $password): void
    {
        $words = ['smileagile', self::EMAIL, 'ada', 'lovelace', 'example', 'com'];
        $english = (new Zxcvbn())->passwordStrength($password, $words)['score'];
        $this->assertGreaterThanOrEqual(PasswordPolicy::MIN_SCORE, $english, 'Accepted by the English dictionaries alone');
        $this->assertLessThan(PasswordPolicy::MIN_SCORE, PasswordPolicy::score($password, self::EMAIL), 'Refused with the French ones');
        $this->assertSame(PasswordPolicy::RULE_GUESSABLE, PasswordPolicy::brokenRule($password, self::EMAIL));
    }

    /**
     * An email's short local part: not looked for (f.e. "jo", in many words); no email: only the service's name
     */
    #[Test]
    public function aShortLocalPart(): void
    {
        $this->assertNull(PasswordPolicy::brokenRule('a mojo for the long journey', 'jo@example.com'));
        $this->assertNull(PasswordPolicy::brokenRule('my ' . self::EMAIL . ' key'));
        $this->assertSame(PasswordPolicy::RULE_PERSONAL, PasswordPolicy::brokenRule('smileagile is great'));
    }

    /**
     * The refusal: a 400 naming its rule, as the forms read it; a value that isn't a text: mandatory
     */
    #[Test]
    public function theRefusal(): void
    {
        foreach (['short' => PasswordPolicy::RULE_TOO_SHORT, 'password1234' => PasswordPolicy::RULE_COMMON] as $password => $rule) {
            try {
                PasswordPolicy::check((string) $password);
                $this->fail('Refused: ' . $password);
            } catch (BadRequest $e) {
                $this->assertSame(400, $e->getCode());
                $this->assertStringStartsWith('"password" refused, rule "' . $rule . '": ', $e->getMessage());
            }
        }

        foreach ([null, ['a list'], 1234567890123] as $value) {
            try {
                PasswordPolicy::check($value);
                $this->fail('Refused: ' . json_encode($value));
            } catch (BadRequest $e) {
                $this->assertSame('"password" is mandatory, a text', $e->getMessage());
            }
        }

        $this->assertSame('élan vital à la plage', PasswordPolicy::check('élan vital à la plage', self::EMAIL));
    }

    /**
     * The French dictionaries: a word per line, ranked, in lower case, unique; the words, accent-free too; each one's
     * license beside it
     */
    #[Test]
    public function theFrenchDictionaries(): void
    {
        $lists = [];
        foreach (\Users\FrenchDictionaryMatch::FILES as $name => $file) {
            $lists[$name] = file($file, FILE_IGNORE_NEW_LINES);
            $this->assertIsArray($lists[$name]);
            $this->assertNotContains('', $lists[$name], $name . ': no empty line');
            $this->assertSame(count($lists[$name]), count(array_unique($lists[$name])), $name . ': unique');
            $this->assertSame($lists[$name], array_map('mb_strtolower', $lists[$name]), $name . ': in lower case');
        }
        $this->assertGreaterThan(19000, count($lists['french_passwords']));
        $this->assertCount(30000, $lists['french_words']);
        $this->assertSame('azerty', $lists['french_passwords'][2], 'Ranked, the most common first');
        $this->assertContains('été', $lists['french_words']);
        $this->assertContains('ete', $lists['french_words'], 'The accent-free spelling');

        $licenses = ['french_passwords' => 'CC BY 4.0', 'french_words' => 'CC BY-SA 4.0'];
        foreach ($licenses as $name => $license) {
            $notice = (string) file_get_contents(preg_replace('/\.txt$/', '.LICENSE', \Users\FrenchDictionaryMatch::FILES[$name]));
            $this->assertStringContainsString($license, $notice, $name);
        }
    }

    /**
     * The blocklist: lines of MIN_LENGTH to MAX_LENGTH characters, in lower case, sorted, unique; its notice beside it
     */
    #[Test]
    public function theBlocklist(): void
    {
        $lines = file(PasswordPolicy::COMMON_FILE, FILE_IGNORE_NEW_LINES);
        $this->assertIsArray($lines);
        $this->assertGreaterThan(40000, count($lines));

        $sorted = $lines;
        sort($sorted, SORT_STRING);
        $this->assertSame($sorted, $lines, 'Sorted');
        $this->assertSame(count($lines), count(array_unique($lines)), 'Unique');
        foreach ($lines as $line) {
            $length = mb_strlen($line);
            if ($length < PasswordPolicy::MIN_LENGTH || $length > PasswordPolicy::MAX_LENGTH || $line !== mb_strtolower($line)) {
                $this->fail('A line out of the rules: ' . $line);
            }
        }

        $notice = (string) file_get_contents(dirname(PasswordPolicy::COMMON_FILE) . '/common-passwords.LICENSE');
        $this->assertStringContainsString('MIT License', $notice);
        $this->assertStringContainsString('Copyright (c) 2018 Daniel Miessler', $notice);
    }
}
