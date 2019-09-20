<?php
/**
 * Class Entity
 *
 * @package Surveys
 */

namespace Surveys;

use Core\Exception\NotImplemented;

/**
 * Class Entity
 *
 * @package Surveys
 */
class Entity extends \Core\DatabaseEntity
{
    /** @var int survey_id */
    protected $survey_id;
    /** @var string uuid */
    protected $uuid;
    /** @var string name */
    protected $name;
    /** @var bool is_anonymous */
    protected $is_anonymous;
    /** @var bool is_closed */
    protected $is_closed;
    /** @var int team_id */
    protected $team_id;
    /** @var string valid_from */
    protected $valid_from;
    /** @var string valid_to */
    protected $valid_to;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     */
    public function __construct(array $data)
    {
        // no id if we're creating
        if (isset($data['survey_id'])) {
            $this->survey_id = (int) $data['survey_id'];
        }

        if (!array_key_exists('uuid', $data)) {
            $this->uuid = bin2hex(random_bytes(18));
        } else {
            $this->uuid = $data['uuid'];
        }

        $this->name         = $data['name'];
        @$this->is_anonymous = (bool) $data['is_anonymous'] ?: true;
        @$this->is_closed    = (bool) $data['is_closed'] ?: false;
        $this->team_id      = (int) $data['team_id'];
        @$this->valid_from   = $data['valid_from'];
        @$this->valid_to     = $data['valid_to'];
    }

    /**
     * Set primary key (survey_id)
     * @param int $id
     */
    public function setId($id)
    {
        $this->setSurveyId($id);
    }

    /**
     * Set survey_id (the primary key)
     * @param int $survey_id
     */
    public function setSurveyId($survey_id)
    {
        $this->survey_id = (int) $survey_id;
    }

    /**
     * Set is_closed
     * @param bool $is_closed
     */
    public function setIsClosed($is_closed)
    {
        $this->is_closed = (bool) $is_closed;
    }


    /** @inheritDoc */
    public function getId()
    {
        return $this->getSurveyId();
    }

    /**
     * Get survey_id
     * @return int
     */
    public function getSurveyId() {
        return $this->survey_id;
    }

    /**
     * Get uuid
     * @return string
     */
    public function getUuid() {
        return $this->uuid;
    }

    /**
     * Get name
     * @return string
     */
    public function getName() {
        return $this->name;
    }

    /**
     * Get is_anonymous
     * @return bool
     */
    public function getIsAnonymous() {
        return $this->is_anonymous;
    }

    /**
     * Get is_closed
     * @return bool
     */
    public function getIsClosed() {
        return $this->is_closed;
    }

    /**
     * Get team_id
     * @return int
     */
    public function getTeamId()
    {
        return $this->team_id;
    }

    /**
     * Get valid_from
     * @return string
     */
    public function getValidFrom()
    {
        return $this->valid_from;
    }

    /**
     * Get valid_to
     * @return string
     */
    public function getValidTo()
    {
        return $this->valid_to;
    }

    /**
     * Kinda a generic setter... for 'is_closed' only!
     *
     * @param string $k
     * @param $v
     *
     * @throws NotImplemented
     */
    public function set(string $k, $v)
    {
        if (strpos($k, '/') === 0) {
            $k = substr($k, 1);
        }

        switch ($k) {
            case 'is_closed':
                $this->setIsClosed($v);
                break;
            default:
                throw new NotImplemented(__METHOD__ . "($k): column not supported");
        }
    }

    /**
     * @inheritDoc
     */
    public function toArray($includeKey = true)
    {
        return
            array_merge(
                $includeKey ? ['survey_id' => $this->getSurveyId()] : [],
                [
                    'uuid' => $this->getUuid(),
                    'name' => $this->getName(),
                    'is_anonymous' => $this->getIsAnonymous(),
                    'is_closed' => $this->getIsClosed(),
                    'team_id' => $this->getTeamId(),
                    'valid_from' => $this->getValidFrom(),
                    'valid_to' => $this->getValidTo()
                ]
            );
    }

}
