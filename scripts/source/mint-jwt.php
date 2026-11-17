<?php
/**
 * Prints a JWT for a user, built as the login does: DEV only, to test the API or the MCP server (#920)
 *
 * Usage, in the dev container:
 *   php scripts/source/mint-jwt.php <user_id>
 *
 * The token expires as the login one (Settings: jwt.expiration, 1h).
 */

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Core\Env;

if (!Env::isDev()) {
    fwrite(STDERR, "DEV only: \\Core\\Env::isDev() must be true" . PHP_EOL);
    exit(1);
}

$userId = (int) ($argv[1] ?? 0);
if ($userId <= 0) {
    fwrite(STDERR, "Usage: php {$argv[0]} <user_id>" . PHP_EOL);
    exit(1);
}

try {
    $user = (new \Users\Mapper(Env::getDb()))->getById($userId);
} catch (\Core\Exception\NotFound $e) {
    fwrite(STDERR, "User #$userId not found" . PHP_EOL);
    exit(1);
}

$request = (new \Slim\Psr7\Factory\ServerRequestFactory())->createServerRequest('POST', 'http://localhost/api/users/auth');
echo (new \Auth\Jwt($request))->withUser($user), PHP_EOL;
