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
    /** @var int|null team_id */
    protected $team_id;
    /** @var int|null organization_id */
    protected $organization_id;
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

        switch ($data['resource']) {
            case Acl::RESOURCE_TEAMS:
                if (!array_key_exists('team_id', $data) || !(int) $data['team_id']) {
                    throw new Runtime('team_id attribute is mandatory for a ' . Acl::RESOURCE_TEAMS);
                }
                if (array_key_exists('organization_id', $data) && (int) $data['organization_id']) {
                    throw new Runtime('organization_id attribute is forbidden for a ' . Acl::RESOURCE_TEAMS);
                }
                $this->setTeamId($data['team_id']);
                break;
            case Acl::RESOURCE_ORGANIZATIONS:
                if (!array_key_exists('organization_id', $data) || !(int) $data['organization_id']) {
                    throw new Runtime('organization_id attribute is mandatory for a ' . Acl::RESOURCE_ORGANIZATIONS);
                }
                if (array_key_exists('team_id', $data) && (int) $data['team_id']) {
                    throw new Runtime('team_id attribute is forbidden for a ' . Acl::RESOURCE_ORGANIZATIONS);
                }
                $this->setOrganizationId($data['organization_id']);
                break;
        }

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
     * Get attached resource's ID
     * @return int
     * @throws Runtime
     */
    public function getResourceId(): int
    {
        switch ($this->getResource()) {
            case Acl::RESOURCE_TEAMS:
                return $this->getTeamId();
            case Acl::RESOURCE_ORGANIZATIONS:
                return $this->getOrganizationId();
        }
        throw new Runtime("Resource must be either teams or organizations");
    }

    /**
     * Set team_id
     * @param int $team_id
     */
    public function setTeamId(?int $team_id): void
    {
        $this->team_id = $team_id;
    }
    /**
     * Get team_id
     * @return int
     */
    public function getTeamId(): ?int
    {
        return $this->team_id;
    }

    /**
     * Set organization_id
     * @param int $organization_id
     */
    public function setOrganizationId(?int $organization_id): void
    {
        $this->organization_id = $organization_id;
    }
    /**
     * Get organization_id
     * @return int
     */
    public function getOrganizationId(): ?int
    {
        return $this->organization_id;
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
                    'team_id'         => $this->getTeamId(),
                    'organization_id' => $this->getOrganizationId(),
                    'jwt'             => $this->getJwt()
                ]
            );
    }

}
