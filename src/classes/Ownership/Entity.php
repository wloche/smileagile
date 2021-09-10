<?php
/**
 * Class Entity
 *
 * @package Ownership
 */

namespace Ownership;

use Auth\Acl;
use Core\DatabaseEntity;
use Core\Exception\NotImplemented;
use Core\Exception\Range;
use Core\Exception\Runtime;

/**
 * Class Entity
 *
 * @package Ownership
 */
class Entity extends DatabaseEntity
{
    /** @var int ownership_id */
    protected $ownership_id;
    /** @var int user_id */
    protected $user_id;
    /** @var string resource, one of @see RESOURCES */
    protected $resource = Acl::RESOURCE_NULL;
    /** @var int team_id */
    protected $team_id;
    /** @var int organization_id */
    protected $organization_id;
    /** @var int is_favorite */
    protected $is_favorite;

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

        if (!array_key_exists('user_id', $data)) {
            throw new Runtime('user_id attribute is mandatory');
        }
        if (!array_key_exists('resource', $data)) {
            throw new Runtime('resource attribute is mandatory');
        }

        $this->setOwnershipId($data['ownership_id'] ?? 0);
        $this->setUserId($data['user_id']);
        $this->setResource($data['resource']);
        $this->setIsFavorite($data['is_favorite'] ?? false);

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
    }

    /**
     * Set primary key (ownership_id)
     * @param int $id
     */
    public function setId($id): void
    {
        $this->setOwnershipId($id);
    }

    /**
     * Set ownership_id (the primary key)
     * @param int $ownership_id
     */
    public function setOwnershipId($ownership_id): void
    {
        $this->ownership_id = (int) $ownership_id;
    }

    /** @inheritDoc */
    public function getId(): int
    {
        return $this->getOwnershipId();
    }

    /**
     * Get ownership_id
     * @return int
     */
    public function getOwnershipId(): ?int
    {
        return $this->ownership_id;
    }

    /**
     * Set user_id
     * @param int $user_id
     */
    public function setUserId($user_id): void
    {
        $this->user_id = (int) $user_id;
    }
    /**
     * Get user_id
     * @return int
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
    public function setResource($resource): void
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
    public function setTeamId($team_id): void
    {
        $this->team_id = (int) $team_id;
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
    public function setOrganizationId($organization_id): void
    {
        $this->organization_id = (int) $organization_id;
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
     * Set is_favorite
     * @param int $is_favorite
     */
    public function setIsFavorite($is_favorite): void
    {
        $this->is_favorite = (int) (bool) $is_favorite;
    }
    /**
     * Get is_favorite
     * @return int
     */
    public function getIsFavorite(): ?int
    {
        return $this->is_favorite;
    }

    /**
     * Kinda a generic setter... for 'is_favorite' only!
     *
     * @param string $k
     * @param $v
     *
     * @throws NotImplemented
     */
    public function set(string $k, $v): void
    {
        if (strpos($k, '/') === 0) {
            $k = substr($k, 1);
        }

        switch ($k) {
            case 'is_favorite':
                $this->setIsFavorite($v);
                break;
            default:
                throw new NotImplemented(__METHOD__ . "($k): column not supported");
        }
    }

    /**
     * @inheritDoc
     */
    protected function _toArray($includeKey = true, array $cols = []): array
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
