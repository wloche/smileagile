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
 * (french-dictionaries.json, scripts/source/french-dictionaries.php), scored as its English ones, by their rank
 *
 * @package Users
 */
final class FrenchDictionaryMatch extends DictionaryMatch
{
    /** The ranked lists, by name, the most common first */
    public const string FILE = __DIR__ . '/french-dictionaries.json';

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
            $lists = json_decode((string) file_get_contents(self::FILE), true);
            foreach (is_array($lists) ? $lists : [] as $name => $words) {
                self::$french[(string) $name] = array_combine(array_map('strval', $words), range(1, count($words)));
            }
        }

        return self::$french;
    }
}
