<?php
/**
 * Class Spec
 *
 * @package ApiDocs
 */

declare(strict_types=1);

namespace ApiDocs;

use Core\Env;
use OpenApi\Annotations\OpenApi;
use OpenApi\Annotations\Operation;
use OpenApi\Attributes as OA;
use OpenApi\Generator;
use Psr\Log\LoggerInterface;

/**
 * Class Spec
 *
 * The REST API's OpenAPI description, generated from the code: the attributes on the API controllers (an operation
 * each), the entities (their schemas), and here the rest (the API itself, its access, its tags, the shared answers).
 * Two versions:
 * - public (`/openapi.yaml`, `/openapi.json`, built at release): without the server-only routes
 * - full (the dev stack's): with them, tagged {@see self::SERVER_ONLY} (callable from the instance itself only)
 *
 * zircote/swagger-php is a dev dependency: built in dev, in the tests and at release (scripts/source/openapi.php),
 * never in production
 *
 * @package ApiDocs
 */
#[OA\OpenApi(
    openapi: OA\OpenApi::VERSION_3_1_0,
    //--- The Bearer first: the API clients (Postman...) take the first one, and can't send a cookie scheme
    security: [['bearerAuth' => []], ['cookieAuth' => []]],
)]
#[OA\Info(
    version: Env::VERSION,
    description: \Core\Product::SUMMARY . "\n\n" . <<<'MD'
        Its REST API: the teams, their surveys and the votes, the departments, the users and the administration, as the
        web app uses them.

        **Access:** sign in with `POST /api/users/auth`. The login token comes back in the `token` cookie; send it
        back as that cookie, or in the `Authorization` header: `Bearer eyJ0eXAiOiJKV1Qi...`. The personal access
        tokens and OAuth work on the MCP server (`/mcp`) only, for the AI assistants: see
        [the AI assistants, step by step](https://www.smileagile.io/views/guest/documentation/MCP-StepByStep).

        **Anonymity:** the results are aggregated, never who voted what.

        **Errors:** a JSON object with the status, f.e. `{"error": "Team does not exist"}`.

        **Questions:** [the contact page](https://www.smileagile.io/views/guest/contact).
        MD,
    title: 'SmileAgile API',
    //--- Its URL the site (Swagger UI's "Website"), its email the app's support address (Settings: contact_support), public
    //--- already ("Report an issue"): Postman's "Contact Support" shows the name and the email, not the URL
    termsOfService: 'https://www.smileagile.io/views/guest/terms',
    contact: new OA\Contact(name: 'SmileAgile', url: 'https://www.smileagile.io', email: 'support@smileagile.io'),
    //--- The code's license (LICENSE); a URL, not the SPDX identifier (one or the other): the clients show a license
    //--- with one only (Postman)
    license: new OA\License(name: 'ISC', url: 'https://opensource.org/license/isc-license-txt'),
)]
#[OA\SecurityScheme(
    securityScheme: 'cookieAuth',
    type: 'apiKey',
    description: 'The login token, set by `POST /api/users/auth`',
    name: 'token',
    in: 'cookie',
)]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    description: "The login token (the `token` cookie's value) in the `Authorization` header",
    bearerFormat: 'JWT',
    scheme: 'bearer',
)]
#[OA\Tag(name: 'Teams', description: 'The teams you own or share, their pictures and exports')]
#[OA\Tag(name: 'Surveys', description: "A team's surveys, one per sprint")]
#[OA\Tag(name: 'Votes', description: "A survey's anonymous votes, from its voting link (no sign-in)")]
#[OA\Tag(name: 'Ownership', description: "A team's owners")]
#[OA\Tag(name: 'Departments', description: 'The departments (organizations) and their teams')]
#[OA\Tag(name: 'Account', description: 'Signing in and out, signing up, the password')]
#[OA\Tag(name: 'Profile', description: 'The signed-in user: their profile, their access tokens, their sign-in identities')]
#[OA\Tag(name: 'Administration', description: 'The users, the settings, the messages, the logs: the administrators only')]
#[OA\Tag(name: 'Health', description: "The service's health")]
#[OA\Tag(name: self::SERVER_ONLY, description: 'Callable from the instance itself only (scripts): in the dev stack\'s description only')]
#[OA\Components(
    schemas: [
        new OA\Schema(
            schema: 'Error',
            required: ['error'],
            properties: [new OA\Property(property: 'error', type: 'string', example: 'Team does not exist')],
        ),
        new OA\Schema(schema: 'Uuid', description: '36 hexadecimal characters', type: 'string', pattern: '^[0-9a-f]{36}$', example: '9f3c2a7e5b1d4c8a0e6f2b9d7a1c3e5f8b0d'),
        new OA\Schema(schema: 'Timestamp', description: 'The database\'s: `YYYY-MM-DD HH:MM:SS`', type: ['string', 'null'], pattern: '^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$', example: '2026-11-30 18:53:00'),
        new OA\Schema(
            schema: 'Health',
            required: ['app', 'database', 'environment'],
            properties: [
                new OA\Property(property: 'app', type: 'object', properties: [
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'version', type: 'string', example: Env::VERSION),
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'success', type: 'boolean'),
                ]),
                new OA\Property(property: 'database', type: 'object', properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'version', type: 'integer', description: 'Its schema\'s version'),
                    new OA\Property(property: 'success', type: 'boolean'),
                ]),
                new OA\Property(property: 'environment', type: 'object', properties: [
                    new OA\Property(property: 'type', type: 'string', enum: ['DEV', 'UAT', 'PROD']),
                    new OA\Property(property: 'up_time', type: 'string', example: 'up 34 minutes'),
                    new OA\Property(property: 'is_under_maintenance', type: ['boolean', 'null'], description: 'Null: the database unreadable'),
                    new OA\Property(property: 'maintenance_reason', type: ['string', 'null'], enum: ['origin_secret_missing', 'setting', null]),
                ]),
            ],
        ),
        new OA\Schema(
            schema: 'Patch',
            description: 'A JSON Patch operation (RFC 6902): `replace` only',
            required: ['op', 'path', 'value'],
            properties: [
                new OA\Property(property: 'op', type: 'string', enum: ['replace']),
                new OA\Property(property: 'path', type: 'string', example: '/is_closed'),
                new OA\Property(property: 'value', example: 1),
            ],
        ),
    ],
    responses: [
        new OA\Response(response: 'BadRequest', description: 'Invalid request: not a JSON body, a value refused', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        new OA\Response(response: 'Unauthorized', description: 'Not signed in, or the login token expired', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        new OA\Response(response: 'Forbidden', description: 'Signed in, but not allowed', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        new OA\Response(response: 'NotFound', description: 'Not found, or not yours', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        new OA\Response(response: 'Conflict', description: 'In conflict with the current state (f.e. a name taken, a survey closed)', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        new OA\Response(response: 'Range', description: 'A value out of range, or missing', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        new OA\Response(response: 'Unprocessable', description: 'Well formed, but refused (f.e. a rule of the account)', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        new OA\Response(response: 'TooManyRequests', description: 'A limit reached (f.e. the day\'s teams or surveys)', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        new OA\Response(response: 'NotImplemented', description: 'An operation or a path not supported (JSON Patch)', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
    ],
    parameters: [
        new OA\Parameter(parameter: 'team_id', name: 'team_id', description: "The team's ID", in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(parameter: 'survey_uuid', name: 'survey_uuid', description: "The survey's UUID, its voting link's", in: 'path', required: true, schema: new OA\Schema(ref: '#/components/schemas/Uuid')),
    ],
)]
class Spec
{

    /** The tag of the routes callable from the instance itself only: left out of the public description */
    public const string SERVER_ONLY = 'Server only';

    /** The production's address: the public description's server */
    public const string SERVER = 'https://www.smileagile.io';

    /** @var string The sources scanned: the classes */
    private const string SOURCES = __DIR__ . '/..';

    /**
     * The description
     *
     * @param bool $full With the server-only routes (the dev stack's)
     * @param string $server The API's address
     * @param LoggerInterface|null $logger swagger-php's warnings (the tests'); none: PHP's
     *
     * @return OpenApi
     */
    public static function build(bool $full, string $server = self::SERVER, ?LoggerInterface $logger = null): OpenApi
    {
        //--- The descriptions written in the attributes only: not the classes' docblocks (internal)
        $generator = new Generator($logger);
        $pipes = [];
        $generator->getProcessorPipeline()->walk(static function (object $pipe) use (&$pipes): void {
            if ($pipe instanceof \OpenApi\Processors\AugmentProperties) {
                $pipes[] = new AugmentProperties();
            } elseif (!$pipe instanceof \OpenApi\Processors\DocBlockDescriptions) {
                $pipes[] = $pipe;
            }
        });
        $openapi = $generator
            ->setProcessorPipeline(new \OpenApi\Utils\Pipeline($pipes))
            ->setVersion(OpenApi::VERSION_3_1_0)
            ->generate([self::SOURCES]);
        if ($openapi === null) {
            throw new \RuntimeException('No OpenAPI description generated');
        }

        $openapi->servers = [new \OpenApi\Annotations\Server(['url' => $server])];
        if (!$full) {
            self::withoutServerOnly($openapi);
        }

        return $openapi;
    }

    /**
     * The server-only operations removed, their paths when empty, their tag
     *
     * @param OpenApi $openapi
     */
    private static function withoutServerOnly(OpenApi $openapi): void
    {
        $paths = [];
        foreach (Generator::isDefault($openapi->paths) ? [] : $openapi->paths as $pathItem) {
            $kept = false;
            foreach ($pathItem->operations() as $operation) {
                if (self::isServerOnly($operation)) {
                    $pathItem->{$operation->method} = Generator::UNDEFINED;
                } else {
                    $kept = true;
                }
            }
            if ($kept) {
                $paths[] = $pathItem;
            }
        }
        $openapi->paths = $paths;
        $openapi->tags = array_values(array_filter(
            Generator::isDefault($openapi->tags) ? [] : $openapi->tags,
            static fn (\OpenApi\Annotations\Tag $tag): bool => $tag->name !== self::SERVER_ONLY
        ));
    }

    /**
     * An operation callable from the instance itself only
     *
     * @param Operation $operation
     *
     * @return bool
     */
    public static function isServerOnly(Operation $operation): bool
    {
        return !Generator::isDefault($operation->tags) && in_array(self::SERVER_ONLY, $operation->tags, true);
    }

}
