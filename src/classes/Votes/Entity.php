<?php
/**
 * Class Entity
 *
 * @package Votes
 */

declare(strict_types=1);

namespace Votes;

use OpenApi\Spec as OAS;

/**
 * Class Entity
 *
 * @package Votes
 */
#[OAS\Schema(
    schema: 'Vote',
    description: 'A vote, anonymous: never who voted',
    required: ['vote_id', 'survey_id', 'happiness', 'undo_token'],
    properties: [
        new OAS\Property(property: 'vote_id', schema: new OAS\Schema(type: 'integer')),
        new OAS\Property(property: 'survey_id', schema: new OAS\Schema(type: 'integer')),
        new OAS\Property(property: 'teammate_id', schema: new OAS\Schema(type: ['integer', 'null'], description: 'Always null: anonymous')),
        new OAS\Property(property: 'happiness', schema: new OAS\Schema(type: 'integer', minimum: 0, maximum: 5, description: '0, very unhappy, to 5, very happy')),
        new OAS\Property(property: 'comment', schema: new OAS\Schema(type: ['string', 'null'], maxLength: 500)),
        new OAS\Property(property: 'undo_token', schema: new OAS\Schema(type: 'string', pattern: '^[a-z0-9]{36}$', description: "The voter's, to change their vote while the survey is open")),
    ],
)]
#[OAS\Schema(
    schema: 'VoteInput',
    required: ['happiness'],
    properties: [
        new OAS\Property(property: 'happiness', schema: new OAS\Schema(type: 'integer', minimum: 0, maximum: 5, example: 4)),
        new OAS\Property(property: 'comment', schema: new OAS\Schema(type: 'string', maxLength: 500, description: 'Optional; shown as text, never as HTML', example: 'Great teamwork on the release')),
    ],
)]
class Entity extends \Core\DatabaseEntity
{
    /** Null unless read from the database: a new vote until saved, an updated one (found by its undo token) */
    protected ?int $vote_id = null;
    /** Set by the controllers, from the survey */
    protected ?int $survey_id = null;
    /** Never set: the votes are anonymous */
    protected ?int $teammate_id = null;
    protected int $happiness;
    protected string $comment;
    protected string $undo_token;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty Refused: no empty one, its data are mandatory ({@see \Core\DatabaseEntity::factory()} refused)
     *
     * @throws \Core\Exception\Range Empty, or a value not valid (the happiness, the comment)
     */
    public function __construct(array $data, bool $empty = false)
    {
        if ($empty) {
            throw new \Core\Exception\Range(static::class . ': no empty one, its data are mandatory');
        }

        // no id if we're creating
        if (isset($data['vote_id'])) {
            $this->vote_id = (int) $data['vote_id'];
        }

        //--- Happiness
        if (!array_key_exists('happiness', $data)) {
            throw new \Core\Exception\Range('Happiness is mandatory');
        }
        if (false === filter_var($data['happiness'], FILTER_VALIDATE_INT)) {
            throw new \Core\Exception\Range('"happiness" must be an INT');
        }
        if ($data['happiness'] < 0 || $data['happiness'] > 5) {
            throw new \Core\Exception\Range('"happiness" must be an INT from 0 to 5');
        }

        //--- Comment: optional, a text (an array or an object refused)
        $comment = $data['comment'] ?? '';
        if (!is_scalar($comment)) {
            throw new \Core\Exception\Range('"comment" must be a string');
        }
        $comment = trim((string) $comment);
        if (strlen($comment) > 500) {
            throw new \Core\Exception\Range('"comment" cannot exceed 500 chars');
        }

        //--- Data is clear!
        $this->survey_id   = isset($data['survey_id']) ? (int) $data['survey_id'] : null;
        $this->teammate_id = isset($data['teammate_id']) ? (int) $data['teammate_id'] : null;
        $this->happiness   = (int) $data['happiness'];
        $this->comment     = $comment;

        //--- Create also a UUID if needed
        if (!array_key_exists('undo_token', $data)) {
            $this->undo_token = $this->generateUuid();
        } else {
            $this->undo_token = (string) $data['undo_token'];
        }
    }

    /**
     * Force a new token on cloning
     */
    public function __clone()
    {
        $this->undo_token = $this->generateUuid();
    }

    /**
     * Set primary key (vote_id)
     */
    public function setId(int $id): void
    {
        $this->setVoteId($id);
    }

    /**
     * Set vote_id (the primary key)
     */
    public function setVoteId(int $vote_id): void
    {
        $this->vote_id = $vote_id;
    }

    /** @inheritDoc */
    public function getId(): ?int
    {
        return $this->getVoteId();
    }

    /**
     * Get vote_id
     */
    public function getVoteId(): ?int
    {
        return $this->vote_id;
    }

    /**
     * Get survey_id
     */
    public function getSurveyId(): ?int
    {
        return $this->survey_id;
    }

    /**
     * Get teammate_id
     */
    public function getTeammateId(): ?int
    {
        return $this->teammate_id;
    }

    /**
     * Get happiness
     */
    public function getHappiness(): int
    {
        return $this->happiness;
    }

    /**
     * Get comment
     */
    public function getComment(): string
    {
        return $this->comment;
    }

    /**
     * Get undo_token
     */
    public function getUndoToken(): string
    {
        return $this->undo_token;
    }

    /** @inheritDoc */
    protected function fields($includeKey = true): array
    {
        return
            array_merge(
                $includeKey ? ['vote_id' => $this->getVoteId()] : [],
                [
                    'survey_id'     => $this->getSurveyId(),
                    'teammate_id'   => $this->getTeammateId(),
                    'happiness'     => $this->getHappiness(),
                    'comment'       => $this->getComment(),
                    'undo_token'    => $this->getUndoToken(),
                ]
            );
    }

}
