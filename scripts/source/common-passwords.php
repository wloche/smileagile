<?php
/**
 * Builds src/classes/Users/common-passwords.txt, the password policy's blocklist (Users\PasswordPolicy): a list's
 * passwords long enough to pass the length (MIN_LENGTH to MAX_LENGTH characters), in lower case, sorted, unique
 *
 * The list: SecLists' (MIT license, its notice in common-passwords.LICENSE), the most common million, pinned to a
 * commit, checked against its SHA-256 (another version: a new commit and checksum here, and in the notice):
 *   curl -sSfL -o /tmp/xato-1m.txt https://raw.githubusercontent.com/danielmiessler/SecLists/c205c36a445bff37f8e58a9ec829105cd4975c58/Passwords/Common-Credentials/xato-net-10-million-passwords-1000000.txt
 *
 * Usage, in the dev container:
 *   php scripts/source/common-passwords.php /tmp/xato-1m.txt
 */

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Users\PasswordPolicy;

/** The list's SHA-256, at its pinned commit */
const SHA256 = '424a3e03a17df0a2bc2b3ca749d81b04e79d59cb7aeec8876a5a3f308d0caf51';

$source = $argv[1] ?? '';
$lines = $source !== '' ? file($source, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : false;
if ($lines === false) {
    fwrite(STDERR, "Usage: php {$argv[0]} <a password list, one per line>" . PHP_EOL);
    exit(1);
}
if (hash_file('sha256', $source) !== SHA256) {
    fwrite(STDERR, $source . ': not the pinned list (its SHA-256 differs)' . PHP_EOL);
    exit(1);
}

$passwords = [];
foreach ($lines as $line) {
    $password = rtrim($line, "\r");
    if (!mb_check_encoding($password, 'UTF-8')) {
        continue;
    }
    $length = mb_strlen($password);
    if ($length >= PasswordPolicy::MIN_LENGTH && $length <= PasswordPolicy::MAX_LENGTH) {
        $passwords[mb_strtolower($password)] = true;
    }
}
$passwords = array_map('strval', array_keys($passwords));
sort($passwords, SORT_STRING);

file_put_contents(PasswordPolicy::COMMON_FILE, implode("\n", $passwords) . "\n");
echo count($passwords) . ' passwords written to ' . PasswordPolicy::COMMON_FILE . PHP_EOL;
