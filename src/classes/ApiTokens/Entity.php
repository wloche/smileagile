<?php
/**
 * Class Entity
 *
 * @package ApiTokens
 */

declare(strict_types=1);

namespace ApiTokens;

use Core\DatabaseEntity;
use Core\Exception\Range;
use OpenApi\Spec as OAS;

/**
 * Class Entity
 *
 * Personal access token of a user, for the MCP server. The token itself is never stored nor sent back after its
 * creation: only its SHA-256 hash is stored (`token_hash`, never in {@see self::fields()}).
 *
 * @package ApiTokens
 */
#[OAS\Schema(
    schema: 'AccessToken',
    description: 'A personal access token, for the MCP server (`/mcp`): never its value, but at its creation',
    required: ['api_token_id', 'name', 'token_prefix', 'scope', 'is_oauth', 'status'],
    properties: [
        new OAS\Property(property: 'api_token_id', schema: new OAS\Schema(type: 'integer')),
        new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string', maxLength: self::MAX_NAME_LENGTH, example: 'Claude Code')),
        new OAS\Property(property: 'token_prefix', schema: new OAS\Schema(type: 'string', example: 'sa_1a2b', description: 'Its first characters, to recognize it')),
        new OAS\Property(property: 'scope', schema: new OAS\Schema(type: 'string', enum: self::SCOPES)),
        new OAS\Property(property: 'is_oauth', schema: new OAS\Schema(type: 'boolean', description: "An AI assistant's connection (OAuth), not a token created here")),
        new OAS\Property(property: 'status', schema: new OAS\Schema(type: 'string', enum: [self::STATUS_ACTIVE, self::STATUS_REVOKED, self::STATUS_EXPIRED])),
        new OAS\Property(property: 'expires_on', schema: new OAS\Schema(ref: '#/components/schemas/Timestamp')),
        new OAS\Property(property: 'last_used_on', schema: new OAS\Schema(ref: '#/components/schemas/Timestamp')),
        new OAS\Property(property: 'revoked_on', schema: new OAS\Schema(ref: '#/components/schemas/Timestamp')),
        new OAS\Property(property: 'created_on', schema: new OAS\Schema(ref: '#/components/schemas/Timestamp')),
    ],
)]
#[OAS\Schema(
    schema: 'NewAccessToken',
    allOf: [
        new OAS\Schema(ref: '#/components/schemas/AccessToken'),
        new OAS\Schema(required: ['token'], properties: [new OAS\Property(property: 'token', schema: new OAS\Schema(type: 'string', description: 'Its value: shown this once only'))]),
    ],
)]
class Entity extends DatabaseEntity
{

    /** Prefix of the tokens, to recognize them (f.e. in a leaked secret scan) */
    public const string PREFIX = 'sa_';

    /** Scope: read only tools */
    public const string SCOPE_READ = 'read';
    /** Scope: read and write tools */
    public const string SCOPE_WRITE = 'write';
    /** @var string[] Scopes */
    public const array SCOPES = [self::SCOPE_READ, self::SCOPE_WRITE];

    /** Default lifetime, in days */
    public const int DEFAULT_EXPIRATION_DAYS = 90;
    /** Maximum lifetime, in days */
    public const int MAX_EXPIRATION_DAYS = 365;

    /** Length of the name */
    public const int MAX_NAME_LENGTH = 100;

    /** Status: can be used */
    public const string STATUS_ACTIVE = 'active';
    /** Status: revoked by the user */
    public const string STATUS_REVOKED = 'revoked';
    /** Status: expired */
    public const string STATUS_EXPIRED = 'expired';

    protected int $api_token_id = 0;
    protected int $user_id;
    /** Given by the user */
    protected string $name;
    /** Beginning of the token (f.e. 'sa_AbCd'), to recognize it in a list */
    protected string $token_prefix;
    /** One of {@see self::SCOPES} */
    protected string $scope = self::SCOPE_READ;
    /** The database's datetimes, as texts */
    protected ?string $expires_on = null;
    protected ?string $last_used_on = null;
    protected ?string $revoked_on = null;
    protected ?string $created_on = null;
    /** Expired, as computed by the database (never compared in PHP: time zones) */
    protected bool $is_expired = false;
    /** The OAuth client of a consent; null for a personal access token */
    protected ?string $oauth_client_id = null;

    /**
     * Entity constructor
     *
     * @param array $data Database row (without the hash)
     * @param bool $empty Refused: no empty one, its data are mandatory ({@see \Core\DatabaseEntity::factory()} refused)
     *
     * @throws Range
     */
    public function __construct(array $data, bool $empty = false)
    {
        if ($empty) {
            throw new \Core\Exception\Range(static::class . ': no empty one, its data are mandatory');
        }

        $this->api_token_id = (int) ($data['api_token_id'] ?? 0);
        $this->user_id = (int) $data['user_id'];
        $this->name = (string) $data['name'];
        $this->token_prefix = (string) $data['token_prefix'];
        $this->setScope((string) ($data['scope'] ?? self::SCOPE_READ));
        $this->expires_on = isset($data['expires_on']) ? (string) $data['expires_on'] : null;
        $this->last_used_on = isset($data['last_used_on']) ? (string) $data['last_used_on'] : null;
        $this->revoked_on = isset($data['revoked_on']) ? (string) $data['revoked_on'] : null;
        $this->created_on = isset($data['created_on']) ? (string) $data['created_on'] : null;
        $this->is_expired = (bool) ($data['is_expired'] ?? false);
        $this->oauth_client_id = isset($data['oauth_client_id']) ? (string) $data['oauth_client_id'] : null;
    }

    /**
     * Generate a new token: the plain value (shown once to the user), its hash (stored) and its prefix (stored)
     *
     * @return array{token: string, hash: string, prefix: string}
     *
     * @throws \Random\RandomException
     */
    public static function generate(): array
    {
        // 30 random bytes => 40 characters, URL safe
        $token = self::PREFIX . rtrim(strtr(base64_encode(random_bytes(30)), '+/', '-_'), '=');

        return [
            'token'  => $token,
            'hash'   => self::hash($token),
            'prefix' => substr($token, 0, strlen(self::PREFIX) + 4),
        ];
    }

    /**
     * Hash of a token, as stored
     *
     * @param string $token
     *
     * @return string SHA-256, hexadecimal (64 characters)
     */
    public static function hash(#[\SensitiveParameter] string $token): string
    {
        return hash('sha256', $token);
    }

    /** @inheritDoc */
    public function getId(): int
    {
        return $this->api_token_id;
    }

    /**
     * @return int
     */
    public function getUserId(): int
    {
        return $this->user_id;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return string
     */
    public function getScope(): string
    {
        return $this->scope;
    }

    /**
     * @param string $scope
     *
     * @throws Range Not one of {@see self::SCOPES}
     */
    public function setScope(string $scope): void
    {
        if (!in_array($scope, self::SCOPES, true)) {
            throw new Range("Unknown scope '$scope'");
        }
        $this->scope = $scope;
    }

    /**
     * The OAuth client of a consent
     *
     * @return string|null Null for a personal access token
     */
    public function getOAuthClientId(): ?string
    {
        return $this->oauth_client_id;
    }

    /**
     * Can the token be used for the write tools?
     *
     * @return bool
     */
    public function canWrite(): bool
    {
        return $this->scope === self::SCOPE_WRITE;
    }

    /**
     * @return string One of the STATUS_* constants
     */
    public function getStatus(): string
    {
        if ($this->revoked_on !== null) {
            return self::STATUS_REVOKED;
        }
        if ($this->is_expired) {
            return self::STATUS_EXPIRED;
        }

        return self::STATUS_ACTIVE;
    }

    /**
     * @inheritDoc
     */
    protected function fields($includeKey = true, array $cols = []): array
    {
        return
            array_merge(
                $includeKey ? ['api_token_id' => $this->getId()] : [],
                [
                    'name'         => $this->getName(),
                    'token_prefix' => $this->token_prefix,
                    'scope'        => $this->getScope(),
                    'is_oauth'     => $this->oauth_client_id !== null,
                    'status'       => $this->getStatus(),
                    'expires_on'   => $this->expires_on,
                    'last_used_on' => $this->last_used_on,
                    'revoked_on'   => $this->revoked_on,
                    'created_on'   => $this->created_on,
                ]
            );
    }

}
