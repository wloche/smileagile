<?php
/**
 * Class Entity
 *
 * @package Surveys
 */

declare(strict_types=1);

namespace Surveys;

use Core\Exception\NotImplemented;
use Core\Exception\Range;
use OpenApi\Spec as OAS;

/**
 * Class Entity
 *
 * @package Surveys
 */
#[OAS\Schema(
    schema: 'Survey',
    required: ['survey_id', 'uuid', 'name', 'is_anonymous', 'is_closed', 'team_id'],
    properties: [
        new OAS\Property(property: 'survey_id', schema: new OAS\Schema(type: 'integer', example: 351)),
        new OAS\Property(property: 'uuid', schema: new OAS\Schema(ref: '#/components/schemas/Uuid', description: 'Its voting link: `/views/surveys/{uuid}/votes`')),
        new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string', example: 'Sprint 2026 WK48 Phoenix')),
        new OAS\Property(property: 'is_anonymous', schema: new OAS\Schema(type: 'integer', enum: [0, 1])),
        new OAS\Property(property: 'is_closed', schema: new OAS\Schema(type: 'integer', enum: [0, 1], description: 'Closed: no more votes; its results and comments readable')),
        new OAS\Property(property: 'team_id', schema: new OAS\Schema(type: 'integer')),
        new OAS\Property(property: 'valid_from', schema: new OAS\Schema(type: ['string', 'null'], format: 'date')),
        new OAS\Property(property: 'valid_to', schema: new OAS\Schema(type: ['string', 'null'], format: 'date')),
    ],
)]
class Entity extends \Core\DatabaseEntity
{
    /** Null until saved: {@see getSurveyId()} then fails */
    protected ?int $survey_id = null;
    /** The voting link's */
    protected string $uuid;
    protected string $name;
    /** Always: the votes are anonymous */
    protected bool $is_anonymous = true;
    protected bool $is_closed = false;
    protected int $team_id;
    /** 'YYYY-MM-DD', or the creation's date and time when read from {@see Mapper::getByTeamId()} */
    protected ?string $valid_from = null;
    /** Idem: the last update's */
    protected ?string $valid_to = null;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty Refused: no empty one, its data are mandatory ({@see \Core\DatabaseEntity::factory()} refused)
     *
     * @throws Range Without a name, or not a text
     */
    public function __construct(array $data, bool $empty = false)
    {
        if ($empty) {
            throw new \Core\Exception\Range(static::class . ': no empty one, its data are mandatory');
        }

        // no id if we're creating
        if (isset($data['survey_id'])) {
            $this->survey_id = (int) $data['survey_id'];
        }

        $this->uuid = isset($data['uuid']) ? (string) $data['uuid'] : $this->generateUuid();

        //--- Mandatory: the database refuses a survey without one
        if (!isset($data['name']) || !is_scalar($data['name'])) {
            throw new Range('"name" is mandatory, a text');
        }
        $this->name       = (string) $data['name'];
        $this->is_closed  = (bool) ($data['is_closed'] ?? false);
        $this->team_id    = (int) ($data['team_id'] ?? 0);
        $this->valid_from = isset($data['valid_from']) ? (string) $data['valid_from'] : null;
        $this->valid_to   = isset($data['valid_to']) ? (string) $data['valid_to'] : null;
    }

    /**
     * Set primary key (survey_id)
     */
    public function setId(int $id): void
    {
        $this->setSurveyId($id);
    }

    /**
     * Set survey_id (the primary key)
     */
    public function setSurveyId(int $survey_id): void
    {
        $this->survey_id = $survey_id;
    }

    /**
     * Set is_closed
     */
    public function setIsClosed(bool $is_closed): void
    {
        $this->is_closed = $is_closed;
    }

    /**
     * Set name
     */
    public function setName(string $name): void
    {
        $this->name = trim($name);
    }

    /**
     * Set valid_from
     * @param string $valid_from Must be 'YYYY-MM-DD'
     * @throws Range
     */
    public function setValidFrom(string $valid_from): void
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
     */
    public function getSurveyId(): int
    {
        return $this->survey_id;
    }

    /**
     * Get uuid
     */
    public function getUuid(): string
    {
        return $this->uuid;
    }

    /**
     * Get name
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Get is_anonymous
     */
    public function getIsAnonymous(): bool
    {
        return $this->is_anonymous;
    }

    /**
     * Get is_closed
     */
    public function getIsClosed(): bool
    {
        return $this->is_closed;
    }

    /**
     * Get team_id
     */
    public function getTeamId(): int
    {
        return $this->team_id;
    }

    /**
     * Get valid_from
     */
    public function getValidFrom(): ?string
    {
        return $this->valid_from;
    }

    /**
     * Get valid_to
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
     * @param mixed  $v A JSON Patch's value: a text, a number or a boolean
     *
     * @throws NotImplemented
     * @throws Range Not a text, a number nor a boolean (an array, an object)
     */
    public function set(string $k, mixed $v): void
    {
        if (strpos($k, '/') === 0) {
            $k = substr($k, 1);
        }
        if ($v !== null && !is_scalar($v)) {
            throw new Range(__METHOD__ . "($k): a text, a number or a boolean expected");
        }

        switch ($k) {
            case 'is_closed':
                $this->setIsClosed((bool) $v);
                break;
            case 'name':
                $this->setName((string) $v);
                break;
            case 'valid_from':
                $this->setValidFrom((string) $v);
                break;
            default:
                throw new NotImplemented(__METHOD__ . "($k): column not supported");
        }
    }

    /**
     * @inheritDoc
     */
    protected function fields($includeKey = true): array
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
