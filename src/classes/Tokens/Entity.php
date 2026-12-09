<?php
/**
 * Class Entity
 *
 * @package Tokens
 */

declare(strict_types=1);

namespace Tokens;

use Auth\Acl;
use Core\DatabaseEntity;
use Core\Exception\Range;
use Core\Exception\Runtime;
use OpenApi\Attributes as OA;

/**
 * Class Entity
 *
 * @package Tokens
 */
#[OA\Schema(
    schema: 'ChartLink',
    description: "A team's public chart link: `/views/teams/{team_id}/chart/token/{jwt}`, readable without signing in",
    required: ['token_id', 'resource', 'resource_id', 'jwt', 'url', 'expires_on'],
    properties: [
        new OA\Property(property: 'token_id', type: 'integer'),
        new OA\Property(property: 'resource', type: 'string', enum: ['teams']),
        new OA\Property(property: 'resource_id', type: 'integer', description: 'The team'),
        new OA\Property(property: 'jwt', type: 'string', description: "The link's token"),
        new OA\Property(property: 'url', type: 'string', format: 'uri', description: 'The link: the chart, a PNG image'),
        new OA\Property(property: 'expires_on', type: 'string', format: 'date-time', description: 'When the link stops working (UTC), about 6 months after its creation'),
    ],
)]
class Entity extends DatabaseEntity
{
    /** 0 until saved; null for an empty one (the ACL's check on creation) */
    protected ?int $token_id = null;
    /** One of {@see Acl::RESOURCES} */
    protected string $resource = Acl::RESOURCE_NULL;
    /** Its team's or organization's ID */
    protected ?int $resource_id = null;
    /** The public chart link's token */
    protected ?string $jwt = null;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty
     * @throws Range
     * @throws Runtime If a mandatory attribute is missing
     */
    public function __construct(array $data, bool $empty = false)
    {
        if ($empty) {
            //--- For Resource check usage, on creation
            return;
        }

        if (!array_key_exists('resource', $data)) {
            throw new Runtime('resource attribute is mandatory');
        }

        $this->setTokenId((int) ($data['token_id'] ?? 0));
        $this->setResource((string) $data['resource']);
        $this->setResourceId((int) $data['resource_id']);
        $this->setJwt((string) $data['jwt']);
    }

    /**
     * Set primary key (token_id)
     */
    public function setId(int $id): void
    {
        $this->setTokenId($id);
    }
    /**
     * Set token_id (the primary key)
     */
    public function setTokenId(int $token_id): void
    {
        $this->token_id = $token_id;
    }

    /** @inheritDoc */
    public function getId(): int
    {
        return $this->getTokenId();
    }
    /**
     * Get token_id
     */
    public function getTokenId(): ?int
    {
        return $this->token_id;
    }

    /**
     * Set resource
     *
     * @param string $resource Resource
     *
     * @return void
     *
     * @throws Range If not in @see ROLES
     */
    public function setResource(string $resource): void
    {
        if (!in_array($resource, Acl::RESOURCES, true)) {
            throw new Range("Unknown resource '$resource'");
        }
        $this->resource = $resource;
    }
    /**
     * Get resource
     * @return string
     */
    public function getResource(): string
    {
        return $this->resource;
    }

    /**
     * Set resource_id
     * @param int $resource_id
     */
    public function setResourceId(int $resource_id): void
    {
        $this->resource_id = $resource_id;
    }
    /**
     * Get attached resource's ID
     */
    public function getResourceId(): int
    {
        return $this->resource_id;
    }

    /**
     * Set jwt
     * @param string $jwt
     */
    public function setJwt(#[\SensitiveParameter] string $jwt): void
    {
        $this->jwt = $jwt;
    }
    /**
     * Get jwt
     * @return string|null
     */
    public function getJwt(): ?string
    {
        return $this->jwt;
    }

    /**
     * The link's path: its team's chart, readable without signing in
     *
     * @return string
     */
    public function getPath(): string
    {
        return "/views/{$this->getResource()}/{$this->getResourceId()}/chart/token/{$this->getJwt()}";
    }

    /**
     * When the link stops working: its token's expiry, UTC
     *
     * @return string F.e. "2027-06-06T14:00:00Z"
     *
     * @throws \Core\Exception\Env
     */
    public function getExpiresOn(): string
    {
        return \Auth\Jwt::parse((string) $this->getJwt())->claims()->get('exp')
            ->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s\\Z');
    }

    /**
     * The link as the API and the MCP tools give it: the token, its address and its expiry
     *
     * @param string $baseUrl F.e. "https://www.smileagile.io" ({@see \Core\Request::baseUrl()})
     * @return array
     *
     * @throws \Core\Exception\Env
     */
    public function toLink(string $baseUrl): array
    {
        return $this->toArray() + ['url' => $baseUrl . $this->getPath(), 'expires_on' => $this->getExpiresOn()];
    }

    /**
     * @inheritDoc
     */
    protected function fields($includeKey = true, array $cols = []): array
    {
        return
            array_merge(
                $includeKey ? ['token_id' => $this->getTokenId()] : [],
                [
                    'resource'        => $this->getResource(),
                    'resource_id'     => $this->getResourceId(),
                    'jwt'             => $this->getJwt()
                ]
            );
    }

}
