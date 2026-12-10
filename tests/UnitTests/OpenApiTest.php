<?php
/**
 * Class OpenApiTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use ApiDocs\Spec;
use Auth\Acl;
use FastRoute\RouteParser\Std;
use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;
use Psr\Log\AbstractLogger;
use Psr\Log\LogLevel;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class OpenApiTest
 *
 * The API's OpenAPI description ({@see Spec}) kept in step with the routes: every API route described, nothing else;
 * the server-only routes tagged and left out of the public description; the guest routes without sign-in
 *
 * @package Tests\UnitTests
 */
class OpenApiTest extends UnitTest
{

    /** @var string The API's routes: under /api, the votes, the health check, the backdoor (server only) */
    private const string API = '#^/(api/|surveys/|health$|backdoor/)#';

    /** @var string The routes outside the API: the pages, this description, OAuth and MCP (their own standards), the dev tools */
    private const string NOT_API = '#^(/views/|/$|/sitemap\.xml$|/skills\.zip$|/llms(-full)?\.txt$|/openapi\.|/\.well-known/|/oauth/|/mcp$|/dev/|/\{path:)#';

    /** @var list<string> A path's operations, its other keys aside (its parameters, its summary...) */
    private const array METHODS = ['get', 'put', 'post', 'delete', 'options', 'head', 'patch', 'trace'];

    /** @var string The OpenAPI 3.1 schema, its ID */
    private const string SCHEMA_ID = 'https://spec.openapis.org/oas/3.1/schema/2022-10-07';

    /** @var string The OpenAPI 3.1 schema (spec.openapis.org) */
    private const string SCHEMA = __DIR__ . '/../fixtures/openapi-3.1-schema.json';

    /** @var array<string, mixed>|null The full description, built once */
    private static ?array $full = null;

    /**
     * Every API route described, with its methods; every operation described a route
     */
    #[Test]
    public function everyRouteDescribed(): void
    {
        $routes = self::routes();
        $operations = array_map(static fn (array $operation): string => $operation[0], self::operations(self::full()));

        $this->assertSame([], array_values(array_diff(array_keys($routes), $operations)), 'Routes not described');
        $this->assertSame([], array_values(array_diff($operations, array_keys($routes))), 'Described, not a route');
    }

    /**
     * Every route either the API's or outside it, by name: a new one decided
     */
    #[Test]
    public function everyRouteClassified(): void
    {
        $unclassified = [];
        foreach ((new \Core\App())->get()->getRouteCollector()->getRoutes() as $route) {
            $pattern = $route->getPattern();
            if (!preg_match(self::API, $pattern) && !preg_match(self::NOT_API, $pattern)) {
                $unclassified[] = $pattern;
            }
        }

        $this->assertSame([], $unclassified, "Neither the API's (OpenApiTest::API) nor outside it (NOT_API)");
    }

    /**
     * Server only: tagged when the route is callable from the instance only, then left out of the public description
     */
    #[Test]
    public function serverOnly(): void
    {
        $routes = self::routes();
        foreach (self::operations(self::full()) as [$key, $operation]) {
            $this->assertSame($routes[$key] === Acl::PRIVILEGE_GUEST_LOCAL, Spec::isServerOnly($operation), "$key: tagged " . Spec::SERVER_ONLY . ' when local only');
        }

        $public = Spec::build(false)->toArray();
        $serverOnly = array_filter(self::operations($public), static fn (array $operation): bool => Spec::isServerOnly($operation[1]));
        $this->assertSame([], $serverOnly, 'None in the public description');
        $this->assertNotContains(Spec::SERVER_ONLY, array_column($public['tags'] ?? [], 'name'));
        $this->assertLessThan(count(self::operations(self::full())), count(self::operations($public)));
    }

    /**
     * The guest routes without sign-in (`security: []`), the others with the login token (the default)
     */
    #[Test]
    public function access(): void
    {
        $routes = self::routes();
        foreach (self::operations(self::full()) as [$key, $operation]) {
            $guest = in_array($routes[$key], [Acl::PRIVILEGE_GUEST, Acl::PRIVILEGE_GUEST_LOCAL], true);
            $this->assertSame($guest, ($operation['security'] ?? null) === [], "$key: " . ($guest ? 'no sign-in' : 'signed in'));
        }
    }

    /**
     * Valid: its version the app's, OpenAPI 3.1, every operation summarized, tagged and answered, its ID unique
     */
    #[Test]
    public function valid(): void
    {
        $openapi = self::full();
        $this->assertSame('3.1.0', $openapi['openapi']);
        $this->assertSame(\Core\Env::getVersion(), $openapi['info']['version']);
        $health = $openapi['components']['schemas']['Health'];
        $this->assertSame(\Core\Env::getVersion(), $health['properties']['app']['properties']['version']['example'], "The health check's example: the app's version");
        $this->assertSame(\Core\Env::getSupportEmail(), $openapi['info']['contact']['email'], "The contact: the app's support address");
        $this->assertStringStartsWith('https://', $openapi['info']['license']['url'], 'The license with a URL: the clients show it then only');

        $ids = [];
        foreach (self::operations($openapi) as [$key, $operation]) {
            $this->assertNotEmpty($operation['summary'] ?? null, "$key: a summary");
            $this->assertNotEmpty($operation['tags'] ?? null, "$key: a tag");
            $this->assertNotEmpty($operation['responses'] ?? null, "$key: its responses");
            $ids[] = $operation['operationId'] ?? null;
        }
        $this->assertSame([], array_values(array_diff_assoc($ids, array_unique($ids))), 'Unique operation IDs');

        //--- Rendered as Markdown by the clients (Swagger UI, Postman): no `<word>`, taken for an HTML tag and dropped; no
        //--- relative link, broken outside the site
        preg_match_all('#"(?:description|summary)": ?"((?:[^"\\\\]|\\\\.)*)"#', (string) json_encode($openapi), $texts);
        foreach ($texts[1] as $text) {
            $this->assertDoesNotMatchRegularExpression('#<[a-z_]+>#i', $text, 'A placeholder in angle brackets');
            $this->assertDoesNotMatchRegularExpression('#\]\(/#', $text, 'A relative link');
        }
    }

    /**
     * Both descriptions valid against the OpenAPI 3.1 schema (spec.openapis.org's, 2022-10-07), built without a warning
     */
    #[Test]
    public function validSchema(): void
    {
        //--- Two of opis's limits worked around: its `$dynamicRef: #meta` resolved to the root (the anchor's schema,
        //--- `$defs/schema`, as a plain `$ref`), its `unevaluatedProperties` blind to the `if`/`then` branches (f.e. a
        //--- query parameter's `explode` refused while absent): left out, the fields' types and requirements still checked
        $schema = str_replace(
            ['{"$dynamicRef":"#meta"}', ',"unevaluatedProperties":false', '"unevaluatedProperties":false,'],
            ['{"$ref":"#/$defs/schema"}', '', ''],
            (string) json_encode(json_decode((string) file_get_contents(self::SCHEMA)))
        );
        $this->assertSame(0, substr_count($schema, '"$dynamicRef":') + substr_count($schema, '"unevaluatedProperties":'), 'Worked around');
        $validator = new Validator();
        $validator->resolver()?->registerRaw($schema, self::SCHEMA_ID);

        foreach (['full' => true, 'public' => false] as $name => $full) {
            $logger = new class extends AbstractLogger {
                /** @var string[] */
                public array $messages = [];

                public function log($level, \Stringable|string $message, array $context = []): void
                {
                    if (!in_array($level, [LogLevel::DEBUG, LogLevel::INFO], true)) {
                        $this->messages[] = "$level: $message";
                    }
                }
            };
            $openapi = Spec::build($full, Spec::SERVER, $logger);
            $this->assertSame([], $logger->messages, "$name: swagger-php's warnings");
            $this->assertTrue($openapi->isValid(), "$name: swagger-php");

            $result = $validator->validate(json_decode($openapi->toJson()), self::SCHEMA_ID);
            $error = $result->error();
            $this->assertTrue($result->isValid(), "$name: " . ($error === null ? '' : json_encode((new ErrorFormatter())->format($error), JSON_PRETTY_PRINT)));
        }
    }

    /**
     * The full description, built once
     *
     * @return array<string, mixed>
     */
    private static function full(): array
    {
        return self::$full ??= Spec::build(true)->toArray();
    }

    /**
     * The API's routes, as the description writes them: `METHOD /path/{param}` (a literal for a fixed parameter, f.e.
     * `{domain:env}`; an optional segment, both ways) => its permission
     *
     * @return array<string, string>
     */
    private static function routes(): array
    {
        $routes = [];
        foreach ((new \Core\App())->get()->getRouteCollector()->getRoutes() as $route) {
            if (!preg_match(self::API, $route->getPattern())) {
                continue;
            }
            foreach ((new Std())->parse($route->getPattern()) as $segments) {
                $path = '';
                foreach ($segments as $segment) {
                    $path .= is_string($segment) ? $segment
                        : (preg_match('/^[a-z_]+$/', $segment[1]) ? $segment[1] : '{' . $segment[0] . '}');
                }
                foreach ($route->getMethods() as $method) {
                    $routes["$method $path"] = \Auth\Permission::of($route);
                }
            }
        }
        ksort($routes);

        return $routes;
    }

    /**
     * The described operations: `METHOD /path` and the operation
     *
     * @param array<string, mixed> $openapi
     *
     * @return list<array{0: string, 1: array<string, mixed>}>
     */
    private static function operations(array $openapi): array
    {
        $operations = [];
        foreach ($openapi['paths'] ?? [] as $path => $pathItem) {
            foreach (array_intersect_key($pathItem, array_flip(self::METHODS)) as $method => $operation) {
                $operations[] = [strtoupper($method) . ' ' . $path, $operation];
            }
        }

        return $operations;
    }

}
