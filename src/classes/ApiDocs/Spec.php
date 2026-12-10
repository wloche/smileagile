<?php
/**
 * Class Spec
 *
 * @package ApiDocs
 */

declare(strict_types=1);

namespace ApiDocs;

use Core\Env;
use OpenApi\Builder\Result;
use OpenApi\Spec as OAS;
use OpenApi\Specification;
use OpenApi\Utils\Pipeline;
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
#[OAS\OpenApi(
    version: '3.1.0',
    //--- The Bearer first: the API clients (Postman...) take the first one, and can't send a cookie scheme
    security: [new OAS\Security\Requirement(scheme: 'bearerAuth'), new OAS\Security\Requirement(scheme: 'cookieAuth')],
)]
#[OAS\Info(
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
    contact: new OAS\Contact(name: 'SmileAgile', url: 'https://www.smileagile.io', email: 'support@smileagile.io'),
    //--- The code's license (LICENSE); a URL, not the SPDX identifier (one or the other): the clients show a license
    //--- with one only (Postman)
    license: new OAS\License(name: 'ISC', url: 'https://opensource.org/license/isc-license-txt'),
)]
#[OAS\Security\Scheme(
    securityScheme: 'cookieAuth',
    type: 'apiKey',
    description: 'The login token, set by `POST /api/users/auth`',
    name: 'token',
    in: 'cookie',
)]
#[OAS\Security\Scheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    description: "The login token (the `token` cookie's value) in the `Authorization` header",
    bearerFormat: 'JWT',
    scheme: 'bearer',
)]
#[OAS\Tag(name: 'Teams', description: 'The teams you own or share, their pictures and exports')]
#[OAS\Tag(name: 'Surveys', description: "A team's surveys, one per sprint")]
#[OAS\Tag(name: 'Votes', description: "A survey's anonymous votes, from its voting link (no sign-in)")]
#[OAS\Tag(name: 'Ownership', description: "A team's owners")]
#[OAS\Tag(name: 'Departments', description: 'The departments (organizations) and their teams')]
#[OAS\Tag(name: 'Account', description: 'Signing in and out, signing up, the password')]
#[OAS\Tag(name: 'Profile', description: 'The signed-in user: their profile, their access tokens, their sign-in identities')]
#[OAS\Tag(name: 'Administration', description: 'The users, the settings, the messages, the logs: the administrators only')]
#[OAS\Tag(name: 'Health', description: "The service's health")]
#[OAS\Tag(name: self::SERVER_ONLY, description: 'Callable from the instance itself only (scripts): in the dev stack\'s description only')]
#[OAS\Components(
    schemas: [
        new OAS\Schema(
            schema: 'Error',
            required: ['error'],
            properties: [new OAS\Property(property: 'error', schema: new OAS\Schema(type: 'string', example: 'Team does not exist'))],
        ),
        new OAS\Schema(schema: 'Uuid', description: '36 hexadecimal characters', type: 'string', pattern: '^[0-9a-f]{36}$', example: '9f3c2a7e5b1d4c8a0e6f2b9d7a1c3e5f8b0d'),
        new OAS\Schema(schema: 'Timestamp', description: 'The database\'s: `YYYY-MM-DD HH:MM:SS`', type: ['string', 'null'], pattern: '^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$', example: '2026-11-30 18:53:00'),
        new OAS\Schema(
            schema: 'Health',
            required: ['app', 'database', 'environment'],
            properties: [
                new OAS\Property(property: 'app', schema: new OAS\Schema(type: 'object', properties: [
                    new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string')),
                    new OAS\Property(property: 'version', schema: new OAS\Schema(type: 'string', example: Env::VERSION)),
                    new OAS\Property(property: 'message', schema: new OAS\Schema(type: 'string')),
                    new OAS\Property(property: 'success', schema: new OAS\Schema(type: 'boolean')),
                ])),
                new OAS\Property(property: 'database', schema: new OAS\Schema(type: 'object', properties: [
                    new OAS\Property(property: 'message', schema: new OAS\Schema(type: 'string')),
                    new OAS\Property(property: 'version', schema: new OAS\Schema(type: 'integer', description: 'Its schema\'s version')),
                    new OAS\Property(property: 'success', schema: new OAS\Schema(type: 'boolean')),
                ])),
                new OAS\Property(property: 'environment', schema: new OAS\Schema(type: 'object', properties: [
                    new OAS\Property(property: 'type', schema: new OAS\Schema(type: 'string', enum: ['DEV', 'UAT', 'PROD'])),
                    new OAS\Property(property: 'up_time', schema: new OAS\Schema(type: 'string', example: 'up 34 minutes')),
                    new OAS\Property(property: 'is_under_maintenance', schema: new OAS\Schema(type: ['boolean', 'null'], description: 'Null: the database unreadable')),
                    new OAS\Property(property: 'maintenance_reason', schema: new OAS\Schema(type: ['string', 'null'], enum: ['origin_secret_missing', 'setting', null])),
                ])),
            ],
        ),
        new OAS\Schema(
            schema: 'Patch',
            description: 'A JSON Patch operation (RFC 6902): `replace` only',
            required: ['op', 'path', 'value'],
            properties: [
                new OAS\Property(property: 'op', schema: new OAS\Schema(type: 'string', enum: ['replace'])),
                new OAS\Property(property: 'path', schema: new OAS\Schema(type: 'string', example: '/is_closed')),
                new OAS\Property(property: 'value', schema: new OAS\Schema(example: 1)),
            ],
        ),
    ],
    responses: [
        new OAS\Response(response: 'BadRequest', description: 'Invalid request: not a JSON body, a value refused', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        new OAS\Response(response: 'Unauthorized', description: 'Not signed in, or the login token expired', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        new OAS\Response(response: 'Forbidden', description: 'Signed in, but not allowed', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        new OAS\Response(response: 'NotFound', description: 'Not found, or not yours', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        new OAS\Response(response: 'Conflict', description: 'In conflict with the current state (f.e. a name taken, a survey closed)', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        new OAS\Response(response: 'Range', description: 'A value out of range, or missing', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        new OAS\Response(response: 'Unprocessable', description: 'Well formed, but refused (f.e. a rule of the account)', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        new OAS\Response(response: 'TooManyRequests', description: 'A limit reached (f.e. the day\'s teams or surveys)', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        new OAS\Response(response: 'NotImplemented', description: 'An operation or a path not supported (JSON Patch)', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
    ],
    parameters: [
        new OAS\Parameter(parameter: 'team_id', name: 'team_id', description: "The team's ID", in: 'path', required: true, schema: new OAS\Schema(type: 'integer')),
        new OAS\Parameter(parameter: 'survey_uuid', name: 'survey_uuid', description: "The survey's UUID, its voting link's", in: 'path', required: true, schema: new OAS\Schema(ref: '#/components/schemas/Uuid')),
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
     * @return Result
     */
    public static function build(bool $full, string $server = self::SERVER, ?LoggerInterface $logger = null): Result
    {
        return (new SpecBuilder($logger))
            ->setVersion('3.1.0')
            ->addSource(self::SOURCES)
            ->withSpecification(static fn (Specification $spec) => $spec->add(new OAS\Server(url: $server)))
            ->withAugmenters(static fn (Pipeline $pipeline) => $pipeline->configure(array_filter([
                //--- The shared components kept, used or not (f.e. a response for the clients to reuse)
                'cleanup' => ['enabled' => false],
                //--- The public one: the server-only operations removed, their tag with them
                'pathFilter' => $full ? null : ['excludeTags' => ['/^' . preg_quote(self::SERVER_ONLY, '/') . '$/']],
            ])))
            ->build();
    }

    /**
     * An operation callable from the instance itself only
     *
     * @param array<string, mixed> $operation The description's, f.e. `paths./backdoor/....get`
     *
     * @return bool
     */
    public static function isServerOnly(array $operation): bool
    {
        return in_array(self::SERVER_ONLY, $operation['tags'] ?? [], true);
    }

}
