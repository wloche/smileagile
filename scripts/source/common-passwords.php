<?php
/**
 * Builds src/classes/Users/common-passwords.txt, the password policy's blocklist (Users\PasswordPolicy): a list's
 * passwords long enough to pass the length (MIN_LENGTH to MAX_LENGTH characters), in lower case, sorted, unique
 *
 * The list: SecLists' (MIT license, its notice in common-passwords.LICENSE), the most common million:
 *   curl -sSfL -o /tmp/xato-1m.txt https://raw.githubusercontent.com/danielmiessler/SecLists/master/Passwords/Common-Credentials/xato-net-10-million-passwords-1000000.txt
 *
 * Usage, in the dev container:
 *   php scripts/source/common-passwords.php /tmp/xato-1m.txt
 */

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Users\PasswordPolicy;

$source = $argv[1] ?? '';
$lines = $source !== '' ? file($source, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : false;
if ($lines === false) {
    fwrite(STDERR, "Usage: php {$argv[0]} <a password list, one per line>" . PHP_EOL);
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
