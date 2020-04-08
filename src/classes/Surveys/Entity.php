<?php
/**
 * Class Entity
 *
 * @package Surveys
 */

namespace Surveys;

use Core\Exception\NotImplemented;
use Core\Exception\Range;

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
            try {
                $this->uuid = bin2hex(random_bytes(18));
            } catch (\Exception $e) {
                $this->uuid = uniqid('', true);
            }
        } else {
            $this->uuid = $data['uuid'];
        }

        $this->name          = $data['name'];
        @$this->is_anonymous = (bool) $data['is_anonymous'] ?: true;
        @$this->is_closed    = (bool) $data['is_closed'] ?: false;
        $this->team_id       = (int) $data['team_id'];
        $this->valid_from    = $data['valid_from'] ?? null;
        $this->valid_to      = $data['valid_to'] ?? null;
    }

    /**
     * Set primary key (survey_id)
     * @param int $id
     */
    public function setId($id): void
    {
        $this->setSurveyId($id);
    }

    /**
     * Set survey_id (the primary key)
     * @param int $survey_id
     */
    public function setSurveyId($survey_id): void
    {
        $this->survey_id = (int) $survey_id;
    }

    /**
     * Set is_closed
     * @param bool $is_closed
     */
    public function setIsClosed($is_closed): void
    {
        $this->is_closed = (bool) $is_closed;
    }

    /**
     * Set name
     * @param string $name
     */
    public function setName($name): void
    {
        $this->name = trim($name);
    }

    /**
     * Set valid_from
     * @param string $valid_from Must be 'YYYY-MM-DD'
     * @throws Range
     */
    public function setValidFrom($valid_from): void
    {
        $date = '';
        try {
            $dt = new \DateTime($valid_from);
            $date = $dt->format('Y-m-d');
        } catch (\Exception $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
            throw new Range(__METHOD__ . "($valid_from): invalid date format, must be YYYY-MM-DD");
        }

        $this->valid_from = $date;
    }

    /** @inheritDoc */
    public function getId(): int
    {
        return $this->getSurveyId();
    }

    /**
     * Get survey_id
     * @return int
     */
    public function getSurveyId(): int
    {
        return $this->survey_id;
    }

    /**
     * Get uuid
     * @return string
     */
    public function getUuid(): string
    {
        return $this->uuid;
    }

    /**
     * Get name
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Get is_anonymous
     * @return bool
     */
    public function getIsAnonymous(): bool
    {
        return $this->is_anonymous;
    }

    /**
     * Get is_closed
     * @return bool
     */
    public function getIsClosed(): bool
    {
        return $this->is_closed;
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
     * Get valid_from
     * @return string
     */
    public function getValidFrom(): ?string
    {
        return $this->valid_from;
    }

    /**
     * Get valid_to
     * @return string
     */
    public function getValidTo(): ?string
    {
        return $this->valid_to;
    }

    /**
     * Kinda a generic setter...
     *
     * Can handle:
     * - 'name':       @uses setName()
     * - 'is_closed':  @uses setIsClosed()
     * - 'valid_from': @uses setValidFrom()
     *
     * @param string $k
     * @param $v
     *
     * @throws NotImplemented
     * @throws Range
     */
    public function set(string $k, $v): void
    {
        if (strpos($k, '/') === 0) {
            $k = substr($k, 1);
        }

        switch ($k) {
            case 'is_closed':
                $this->setIsClosed($v);
                break;
            case 'name':
                $this->setName($v);
                break;
            case 'valid_from':
                $this->setValidFrom($v);
                break;
            default:
                throw new NotImplemented(__METHOD__ . "($k): column not supported");
        }
    }

    /**
     * @inheritDoc
     */
    protected function _toArray($includeKey = true): array
    {
        return
            array_merge(
                $includeKey ? ['survey_id' => $this->getSurveyId()] : [],
                [
                    'uuid'         => $this->getUuid(),
                    'name'         => $this->getName(),
                    'is_anonymous' => (int) $this->getIsAnonymous(),
                    'is_closed'    => (int) $this->getIsClosed(),
                    'team_id'      => $this->getTeamId(),
                    'valid_from'   => $this->getValidFrom(),
                    'valid_to'     => $this->getValidTo()
                ]
            );
    }

}
