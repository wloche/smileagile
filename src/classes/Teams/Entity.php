<?php
namespace Teams;

class Entity extends \Core\DatabaseEntity
{
    protected $team_id;
    protected $user_id;
    protected $uuid;
    protected $name;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     */
    public function __construct(array $data) {
        // no id if we're creating
        if (isset($data['team_id'])) {
            $this->team_id = $data['team_id'];
        }

        $this->user_id = $data['user_id'];
        $this->uuid = $data['uuid'];
        $this->name = $data['name'];
    }

    public function getId()
    {
        return $this->getTeamId();
    }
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

    public function toArray($includeKey = true)
    {
        return [
            'team_id'   => $this->getTeamId(),
            'user_id'   => $this->getUserId(),
            'uuid'      => $this->getUuid(),
            'name'      => $this->getName()
        ];
    }

}
