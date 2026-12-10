<?php
/**
 * The API's public OpenAPI description (ApiDocs\Spec), as release.sh builds it: <folder>/openapi.yaml and openapi.json,
 * without the server-only routes. zircote/swagger-php is a dev dependency: run before `composer install --no-dev`
 *
 * Usage: php scripts/source/openapi.php <folder> [server URL]
 * - the server URL: production's by default; `/` (relative: wherever the description is served) for UAT
 * The dev stack serves the full description itself (/openapi.yaml, /openapi.json: ApiDocs\Controller)
 *
 * @package Tools
 */

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

if ($argc < 2 || $argc > 3) {
    fwrite(STDERR, "Usage: php {$argv[0]} <folder> [server URL]\n");
    exit(1);
}
[$folder, $server] = [rtrim($argv[1], '/'), $argv[2] ?? ApiDocs\Spec::SERVER];
if (!is_dir($folder) && !mkdir($folder, 0775, true)) {
    fwrite(STDERR, "Cannot create $folder\n");
    exit(1);
}

//--- swagger-php's warnings fail the build, as they fail the tests (OpenApiTest)
$logger = new class extends Psr\Log\AbstractLogger {
    /** @var string[] */
    public array $warnings = [];

    public function log($level, \Stringable|string $message, array $context = []): void
    {
        if (!in_array($level, [Psr\Log\LogLevel::DEBUG, Psr\Log\LogLevel::INFO], true)) {
            $this->warnings[] = "$level: $message";
        }
    }
};
$openapi = ApiDocs\Spec::build(false, $server, $logger);
if ($logger->warnings !== []) {
    fwrite(STDERR, implode("\n", $logger->warnings) . "\n");
    exit(1);
}

file_put_contents("$folder/openapi.yaml", $openapi->toYaml());
file_put_contents("$folder/openapi.json", $openapi->toJson(JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
echo "OpenAPI {$openapi->toArray()['info']['version']}, server $server: $folder/openapi.yaml, $folder/openapi.json\n";
