<?php
/**
 * Deletes an OAuth client registered for the documentation's screenshots (screenshots.sh): DEV only
 *
 * Usage, in the dev container:
 *   php scripts/screenshots/delete-oauth-client.php <client_id>
 */

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Core\Env;

if (!Env::isDev()) {
    fwrite(STDERR, "DEV only: \\Core\\Env::isDev() must be true" . PHP_EOL);
    exit(1);
}

$clientId = (string) ($argv[1] ?? '');
if ($clientId === '') {
    fwrite(STDERR, "Usage: php {$argv[0]} <client_id>" . PHP_EOL);
    exit(1);
}

$stmt = Env::getDb()->prepare('delete from oauth_client where client_id = :client_id');
$stmt->execute(['client_id' => $clientId]);
echo $stmt->rowCount() . PHP_EOL;
