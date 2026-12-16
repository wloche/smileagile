<?php
/**
 * Class FrenchDictionaryMatch
 * @package Users
 */

declare(strict_types=1);

namespace Users;

use ZxcvbnPhp\Matchers\DictionaryMatch;

/**
 * zxcvbn's dictionaries in French (its own are English): the common French passwords, the frequent French words
 * (french-passwords.txt, french-words.txt: scripts/source/french-dictionaries.php), scored as its English ones, by
 * their rank: the line's number, the most common first
 *
 * @package Users
 */
final class FrenchDictionaryMatch extends DictionaryMatch
{
    /** The ranked lists, by name: a word per line, the most common first, a license beside each (.LICENSE) */
    public const array FILES = [
        'french_passwords' => __DIR__ . '/french-passwords.txt',
        'french_words'     => __DIR__ . '/french-words.txt',
    ];

    /** @var array<string, array<string, int>> The lists, as word => rank, loaded once */
    private static array $french = [];

    /**
     * The password's French words
     *
     * @param string               $password
     * @param array<int, string>   $userInputs        Not used: zxcvbn's own matcher takes them
     * @param array<string, mixed> $rankedDictionaries Not used: the French ones
     *
     * @return DictionaryMatch[]
     */
    public static function match(string $password, array $userInputs = [], array $rankedDictionaries = []): array
    {
        return parent::match($password, [], self::french());
    }

    /**
     * @return array<string, array<string, int>>
     */
    private static function french(): array
    {
        if (self::$french === []) {
            foreach (self::FILES as $name => $file) {
                $words = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
                self::$french[$name] = $words === [] ? [] : array_combine($words, range(1, count($words)));
            }
        }

        return self::$french;
    }
}
