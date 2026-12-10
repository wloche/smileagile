<?php
/**
 * Class Entity
 *
 * @package OrganizationsTeams
 */

declare(strict_types=1);

namespace OrganizationsTeams;

use \Core\Exception\Range;
use Core\Exception\Runtime;
use OpenApi\Spec as OAS;

/**
 * Class Entity
 *
 * @package OrganizationsTeams
 */
#[OAS\Schema(
    schema: 'DepartmentTeam',
    required: ['organization_id', 'team_id'],
    properties: [
        new OAS\Property(property: 'organization_id', schema: new OAS\Schema(type: 'integer')),
        new OAS\Property(property: 'team_id', schema: new OAS\Schema(type: 'integer')),
    ],
)]
class Entity extends \Core\DatabaseEntity
{
    /** Null for an empty one only (the ACL's check on creation) */
    protected ?int $organization_id = null;
    protected ?int $team_id = null;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty
     *
     * @throws Range Without its organization or its team
     */
    public function __construct(array $data, bool $empty = false)
    {
        if ($empty) {
            //--- For Resource check usage, on creation
            return;
        }

        if (!array_key_exists('organization_id', $data) || ! (int) $data['organization_id']) {
            throw new Range('"organization_id" is mandatory');
        }
        $this->organization_id = (int) $data['organization_id'];

        if (!array_key_exists('team_id', $data) || ! (int) $data['team_id']) {
            throw new Range('"team_id" is mandatory');
        }
        $this->team_id = (int) $data['team_id'];
    }

    /**
     * Set primary key (organization_id)
     * @param int $id
     * @throws Runtime
     */
    public function setId(int $id): void
    {
        throw new Runtime(__METHOD__ . "($id): Not valid");
    }

    /**
     * Set organization_id
     */
    public function setOrganizationId(int $organization_id): void
    {
        $this->organization_id = $organization_id;
    }

    /**
     * @inheritDoc
     * @throws Runtime
     */
    public function getId(): int
    {
        throw new Runtime(__METHOD__ . "(): Not valid");
    }

    /**
     * Get organization_id
     */
    public function getOrganizationId(): int
    {
        return $this->organization_id;
    }

    /**
     * Set team_id
     */
    public function setTeamId(int $team_id): self
    {
        $this->team_id = $team_id;
        return $this;
    }
    /**
     * Get team_id
     */
    public function getTeamId(): int
    {
        return $this->team_id;
    }

    /**
     * @inheritDoc
     */
    public function fromArray(array $values): self
    {
        $newEntity = clone $this;

        $newEntity->setOrganizationId((int) ($values['organization_id'] ?? 0));
        $newEntity->setTeamId((int) ($values['team_id'] ?? 0));

        return $newEntity;
    }

    /**
     * @inheritDoc
     */
    protected function fields($includeKey = true): array
    {
        return
            [
                'organization_id' => $this->getOrganizationId(),
                'team_id'         => $this->getTeamId()
            ];
    }

}
