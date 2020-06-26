<?php
/**
 * Class Entity
 *
 * @package OrganizationsTeams
 */

namespace OrganizationsTeams;

use \Core\Exception\Range;
use Core\Exception\Runtime;

/**
 * Class Entity
 *
 * @package OrganizationsTeams
 */
class Entity extends \Core\DatabaseEntity
{
    /** @var int organization_id */
    protected $organization_id;
    /** @var int team_id */
    protected $team_id;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty
     *
     * @throws Range
     * @throws \Exception
     * @todo Sanity checks
     */
    public function __construct(array $data, $empty = false)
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
        $this->team_id = $data['team_id'];
    }

    /**
     * Set primary key (organization_id)
     * @param int $id
     * @throws Runtime
     */
    public function setId($id): void
    {
        throw new Runtime(__METHOD__ . "($id): Not valid");
    }

    /**
     * Set organization_id
     * @param $organization_id
     */
    public function setOrganizationId($organization_id): void
    {
        $this->organization_id = (int) $organization_id;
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
     * @return int
     */
    public function getOrganizationId(): int
    {
        return $this->organization_id;
    }

    /**
     * Set team_id
     * @param int $team_id
     * @return Entity
     */
    public function setTeamId(int $team_id): self
    {
        $this->team_id = (int) $team_id;
        return $this;
    }
    /**
     * Get team_id
     * @return int
     */
    public function getTeamId(): int
    {
        return $this->team_id;
    }

    /**
     * @inheritDoc
     */
    public function fromArray(array $values): \Core\Entity
    {
        $newEntity = clone $this;

        $newEntity->setOrganizationId($values['organization_id']);
        $newEntity->setTeamId($values['team_id']);

        return $newEntity;
    }

    /**
     * @inheritDoc
     */
    protected function _toArray($includeKey = true): array
    {
        return
            [
                'organization_id' => $this->getOrganizationId(),
                'team_id'         => $this->getTeamId()
            ];
    }

}
