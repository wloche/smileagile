<?php
/**
 * Class Entity
 *
 * @package Teams
 */

namespace Teams;

use \Core\Exception\Range;

/**
 * Class Entity
 *
 * @package Teams
 */
class Entity extends \Core\DatabaseEntity
{
    /** @var int */
    protected $team_id;
    /** @var int */
    protected $user_id;
    /** @var string */
    protected $uuid;
    /** @var string */
    protected $name;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     *
     * @throws Range
     *
     * @todo Sanity checks
     */
    public function __construct(array $data) {
        $this->team_id = $data['team_id'] ?? null;

        if (!array_key_exists('user_id', $data)) {
            throw new Range('"user_id" is mandatory');
        }
        $this->user_id = (int) $data['user_id'];

        if (!array_key_exists('uuid', $data)) {
            $this->uuid = bin2hex(random_bytes(18));
        } else {
            $this->uuid = $data['uuid'];
        }

        $data['name'] = trim($data['name'] ?? '');
        if (!$data['name']) {
            throw new Range('"name" is mandatory');
        }
        if (strlen($data['name']) > 45) {
            throw new Range('"name" cannot exceed 45 chars');
        }
        $this->name = $data['name'];
    }

    /** @inheritDoc */
    public function getId()
    {
        return $this->getTeamId();
    }

    /**#@+ Setter */
    public function setId($id): void
    {
        $this->setTeamId($id);
    }

    public function setTeamId($team_id): int
    {
        return $this->team_id = (int) $team_id;
    }
    /**#@- */

    /**#@+ Getter */
    public function getTeamId()
    {
        return $this->team_id;
    }

    public function getUserId() {
        return $this->user_id;
    }

    public function getUuid() {
        return $this->uuid;
    }

    public function getName() {
        return $this->name;
    }
    /**#@- */

    /**
     * @inheritDoc
     */
    public function toArray($includeKey = true): array
    {
        return
            array_merge(
                $includeKey ? ['team_id' => $this->getTeamId()] : [],
                [
                    'user_id'   => $this->getUserId(),
                    'uuid'      => $this->getUuid(),
                    'name'      => $this->getName()
                ]
            );
    }

}
