<?php
/**
 * Builds src/classes/Users/french-passwords.txt and french-words.txt, the French dictionaries zxcvbn scores a password
 * against (Users\FrenchDictionaryMatch), beside its English ones: a word per line, the most common first, in lower case;
 * each accented word followed by its accent-free spelling ("ete" after "été")
 *
 * The lists (their notices beside them, french-passwords.LICENSE, french-words.LICENSE), each pinned to a commit,
 * checked against its SHA-256 (another version: a new commit and checksum here, and in its notice):
 * - french-passwords.txt, SecLists' French passwords (from Richelieu, CC BY 4.0):
 *   curl -sSfL -o /tmp/french-passwords.txt https://raw.githubusercontent.com/danielmiessler/SecLists/194f01dca78d3a5cf72cb66d7dc4b8acc96b54a3/Passwords/Common-Credentials/Language-Specific/French-common-password-list-top-20000.txt
 * - french-words.txt, FrequencyWords' French words (subtitles, CC BY-SA 4.0), the 30,000 most frequent, letters only:
 *   curl -sSfL -o /tmp/fr_50k.txt https://raw.githubusercontent.com/hermitdave/FrequencyWords/8863f1a993b7b3f1bb3beed50b95525820c3171a/content/2018/fr/fr_50k.txt
 *
 * Usage, in the dev container:
 *   php scripts/source/french-dictionaries.php /tmp/french-passwords.txt /tmp/fr_50k.txt
 */

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Users\FrenchDictionaryMatch;

/** The words kept, as zxcvbn's English lists */
const WORDS = 30000;

/** The lists' SHA-256, at their pinned commits */
const PASSWORDS_SHA256 = '6eed7c682afb0b085b1a2664c3f4be6df933c7fcfbe4389023cb51e4ab4de15a';
const WORDS_SHA256 = 'f81f7c570b6433764da99aa30f4dfb08d81c5926301377b709af23a13b1f9596';

[$passwordsFile, $wordsFile] = [$argv[1] ?? '', $argv[2] ?? ''];
$passwordLines = $passwordsFile !== '' ? file($passwordsFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : false;
$wordLines = $wordsFile !== '' ? file($wordsFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : false;
if ($passwordLines === false || $wordLines === false) {
    fwrite(STDERR, "Usage: php {$argv[0]} <French passwords, one per line> <French words, \"word count\" per line>" . PHP_EOL);
    exit(1);
}
foreach ([[$passwordsFile, PASSWORDS_SHA256], [$wordsFile, WORDS_SHA256]] as [$file, $sha256]) {
    if (hash_file('sha256', $file) !== $sha256) {
        fwrite(STDERR, $file . ': not the pinned list (its SHA-256 differs)' . PHP_EOL);
        exit(1);
    }
}

/**
 * A ranked list: lower case, the first rank kept, the accent-free spelling added
 *
 * @param string[] $entries
 * @param int      $max
 *
 * @return string[]
 */
function ranked(array $entries, int $max): array
{
    $ranked = [];
    foreach ($entries as $entry) {
        $entry = mb_strtolower(trim($entry));
        if ($entry === '' || !mb_check_encoding($entry, 'UTF-8') || isset($ranked[$entry])) {
            continue;
        }
        $ranked[$entry] = true;
        $plain = (string) iconv('UTF-8', 'ASCII//TRANSLIT', $entry);
        if ($plain !== '' && $plain !== $entry && !isset($ranked[$plain]) && !str_contains($plain, '?')) {
            $ranked[$plain] = true;
        }
        if (count($ranked) >= $max) {
            break;
        }
    }

    return array_map('strval', array_keys($ranked));
}

setlocale(LC_CTYPE, 'C.UTF-8');
$words = [];
foreach ($wordLines as $line) {
    $word = explode(' ', trim($line))[0];
    if (preg_match('/^\p{L}+$/u', $word) === 1) {
        $words[] = $word;
    }
}

$dictionaries = [
    'french_passwords' => ranked(array_map(fn(string $line): string => rtrim($line, "\r"), $passwordLines), PHP_INT_MAX),
    'french_words'     => ranked($words, WORDS),
];
foreach ($dictionaries as $name => $list) {
    $file = FrenchDictionaryMatch::FILES[$name];
    file_put_contents($file, implode("\n", $list) . "\n");
    echo count($list) . ' lines written to ' . $file . PHP_EOL;
}
