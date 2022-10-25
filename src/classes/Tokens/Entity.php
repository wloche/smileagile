<?php
/**
 * Class Entity
 *
 * @package Tokens
 */

namespace Tokens;

use Auth\Acl;
use Core\DatabaseEntity;
use Core\Exception\Range;
use Core\Exception\Runtime;

/**
 * Class Entity
 *
 * @package Tokens
 */
class Entity extends DatabaseEntity
{
    /** @var int $token_id */
    protected $token_id;
    /** @var string resource, one of @see RESOURCES */
    protected $resource = Acl::RESOURCE_NULL;
    /** @var int|null resource_id */
    protected $resource_id;
    /** @var string jwt */
    protected $jwt;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty
     * @throws Range
     * @throws Runtime If a mandatory attribute is missing
     */
    public function __construct(array $data, $empty = false)
    {
        if ($empty) {
            //--- For Resource check usage, on creation
            return;
        }

        if (!array_key_exists('resource', $data)) {
            throw new Runtime('resource attribute is mandatory');
        }

        $this->setTokenId($data['token_id'] ?? 0);
        $this->setResource($data['resource']);
        $this->setResourceId($data['resource_id']);
        $this->setJwt($data['jwt']);
    }

    /**
     * Set primary key (token_id)
     * @param int $id
     */
    public function setId($id): void
    {
        $this->setTokenId($id);
    }
    /**
     * Set token_id (the primary key)
     * @param int $token_id
     */
    public function setTokenId($token_id): void
    {
        $this->token_id = (int) $token_id;
    }

    /** @inheritDoc */
    public function getId(): int
    {
        return $this->getTokenId();
    }
    /**
     * Get ownership_id
     * @return int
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
        if (!in_array($resource, Acl::RESOURCES)) {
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
     * @return int
     * @throws Runtime
     */
    public function getResourceId(): int
    {
        return $this->resource_id;
    }

    /**
     * Set jwt
     * @param string $jwt
     */
    public function setJwt(string $jwt): void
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
     * @inheritDoc
     */
    protected function _toArray($includeKey = true, array $cols = []): array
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
