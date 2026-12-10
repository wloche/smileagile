<?php
/**
 * Class Entity
 *
 * @package Ownership
 */

declare(strict_types=1);

namespace Ownership;

use Auth\Acl;
use Core\DatabaseEntity;
use Core\Exception\NotImplemented;
use Core\Exception\Range;
use Core\Exception\Runtime;
use OpenApi\Spec as OAS;

/**
 * Class Entity
 *
 * @package Ownership
 */
#[OAS\Schema(
    schema: 'Ownership',
    description: "A user owning a team",
    required: ['user_id', 'resource', 'team_id'],
    properties: [
        new OAS\Property(property: 'ownership_id', schema: new OAS\Schema(type: 'integer')),
        new OAS\Property(property: 'user_id', schema: new OAS\Schema(type: 'integer')),
        new OAS\Property(property: 'resource', schema: new OAS\Schema(type: 'string', enum: ['teams'])),
        new OAS\Property(property: 'team_id', schema: new OAS\Schema(type: 'integer')),
        new OAS\Property(property: 'organization_id', schema: new OAS\Schema(type: ['integer', 'null'])),
        new OAS\Property(property: 'is_favorite', schema: new OAS\Schema(type: ['integer', 'null'], enum: [0, 1, null], description: "Its owner's favorite")),
    ],
)]
class Entity extends DatabaseEntity
{
    /** 0 until saved; null for an empty one (the ACL's check on creation) */
    protected ?int $ownership_id = null;
    protected ?int $user_id = null;
    /** One of {@see Acl::RESOURCES} */
    protected string $resource = Acl::RESOURCE_NULL;
    /** A team's ownership: its team */
    protected ?int $team_id = null;
    /** An organization's ownership: its organization */
    protected ?int $organization_id = null;
    /** 0 or 1 */
    protected ?int $is_favorite = null;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty
     * @throws Range The resource unknown
     * @throws Runtime If a mandatory attribute is missing
     */
    public function __construct(array $data, bool $empty = false)
    {
        if ($empty) {
            //--- For Resource check usage, on creation
            return;
        }

        if (!array_key_exists('user_id', $data)) {
            throw new Runtime('user_id attribute is mandatory');
        }
        if (!array_key_exists('resource', $data)) {
            throw new Runtime('resource attribute is mandatory');
        }

        if (!is_scalar($data['resource'])) {
            throw new Range('Unknown resource');
        }

        $this->setOwnershipId((int) ($data['ownership_id'] ?? 0));
        $this->setUserId((int) $data['user_id']);
        $this->setResource((string) $data['resource']);
        $this->setIsFavorite((bool) ($data['is_favorite'] ?? false));

        switch ($data['resource']) {
            case Acl::RESOURCE_TEAMS:
                if (!array_key_exists('team_id', $data) || !(int) $data['team_id']) {
                    throw new Runtime('team_id attribute is mandatory for a ' . Acl::RESOURCE_TEAMS);
                }
                if (array_key_exists('organization_id', $data) && (int) $data['organization_id']) {
                    throw new Runtime('organization_id attribute is forbidden for a ' . Acl::RESOURCE_TEAMS);
                }
                $this->setTeamId((int) $data['team_id']);
                break;
            case Acl::RESOURCE_ORGANIZATIONS:
                if (!array_key_exists('organization_id', $data) || !(int) $data['organization_id']) {
                    throw new Runtime('organization_id attribute is mandatory for a ' . Acl::RESOURCE_ORGANIZATIONS);
                }
                if (array_key_exists('team_id', $data) && (int) $data['team_id']) {
                    throw new Runtime('team_id attribute is forbidden for a ' . Acl::RESOURCE_ORGANIZATIONS);
                }
                $this->setOrganizationId((int) $data['organization_id']);
                break;
        }
    }

    /**
     * Set primary key (ownership_id)
     */
    public function setId(int $id): void
    {
        $this->setOwnershipId($id);
    }

    /**
     * Set ownership_id (the primary key)
     */
    public function setOwnershipId(int $ownership_id): void
    {
        $this->ownership_id = $ownership_id;
    }

    /** @inheritDoc */
    public function getId(): int
    {
        return $this->getOwnershipId();
    }

    /**
     * Get ownership_id
     */
    public function getOwnershipId(): ?int
    {
        return $this->ownership_id;
    }

    /**
     * Set user_id
     */
    public function setUserId(int $user_id): void
    {
        $this->user_id = $user_id;
    }
    /**
     * Get user_id
     */
    public function getUserId(): ?int
    {
        return $this->user_id;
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
     * Get attached resource's ID
     * @return int|null
     * @throws Runtime
     */
    public function getResourceId(): ?int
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
     */
    public function setTeamId(int $team_id): void
    {
        $this->team_id = $team_id;
    }
    /**
     * Get team_id
     */
    public function getTeamId(): ?int
    {
        return $this->team_id;
    }

    /**
     * Set organization_id
     */
    public function setOrganizationId(int $organization_id): void
    {
        $this->organization_id = $organization_id;
    }
    /**
     * Get organization_id
     */
    public function getOrganizationId(): ?int
    {
        return $this->organization_id;
    }

    /**
     * Set is_favorite
     */
    public function setIsFavorite(bool $is_favorite): void
    {
        $this->is_favorite = (int) $is_favorite;
    }
    /**
     * Get is_favorite: 0 or 1
     */
    public function getIsFavorite(): ?int
    {
        return $this->is_favorite;
    }

    /**
     * Kinda a generic setter... for 'is_favorite' only!
     *
     * @param string $k
     * @param mixed  $v A JSON Patch's value
     *
     * @throws NotImplemented
     */
    public function set(string $k, mixed $v): void
    {
        if (strpos($k, '/') === 0) {
            $k = substr($k, 1);
        }

        switch ($k) {
            case 'is_favorite':
                $this->setIsFavorite((bool) $v);
                break;
            default:
                throw new NotImplemented(__METHOD__ . "($k): column not supported");
        }
    }

    /**
     * @inheritDoc
     */
    protected function fields($includeKey = true, array $cols = []): array
    {
        return
            array_merge(
                $includeKey ? ['ownership_id' => $this->getOwnershipId()] : [],
                [
                    'user_id'         => $this->getUserId(),
                    'resource'        => $this->getResource(),
                    'team_id'         => $this->getTeamId(),
                    'organization_id' => $this->getOrganizationId(),
                    'is_favorite'     => $this->getIsFavorite()
                ]
            );
    }

}
