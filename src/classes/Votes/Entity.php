<?php
/**
 * Class Entity
 *
 * @package Votes
 */

namespace Votes;

/**
 * Class Entity
 *
 * @package Votes
 */
class Entity extends \Core\DatabaseEntity
{
    /** @var int vote_id */
    protected $vote_id;
    /** @var int survey_id */
    protected $survey_id;
    /** @var int teammate_id */
    protected $teammate_id;
    /** @var int happiness */
    protected $happiness;
    /** @var string comment */
    protected $comment;
    /** @var string undo_token */
    protected $undo_token;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * 
     * @todo Replace OutOfBoundsException
     */
    public function __construct(array $data)
    {
        // no id if we're creating
        if (isset($data['vote_id'])) {
            $this->vote_id = $data['vote_id'];
        }

        //--- Happiness
        if (!array_key_exists('happiness', $data)) {
            throw new \OutOfBoundsException('Happiness is mandatory');
        }
        if (false === filter_var($data['happiness'], FILTER_VALIDATE_INT)) {
            throw new \OutOfBoundsException('"happiness" must be an INT');
        }
        if ($data['happiness'] < 0 || $data['happiness'] > 5) {
            throw new \OutOfBoundsException('"happiness" must be an INT from 0 to 5');
        }

        //--- Comment
        $data['comment'] = @trim($data['comment']);
        if (strlen($data['comment']) > 500) {
            throw new \OutOfBoundsException('"comment" cannot exceed 500 chars');
        }

        //--- Data is clear!
        $this->survey_id   = @$data['survey_id'];
        $this->teammate_id = @$data['teammate_id'];
        $this->happiness   = (int) $data['happiness'];
        $this->comment     = $data['comment'];

        //--- Create also a UUID if needed
        if (!array_key_exists('undo_token', $data)) {
            $this->undo_token = $this->generateUuid();
        } else {
            $this->undo_token = $data['undo_token'];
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
     * @param int $id
     */
    public function setId($id)
    {
        $this->setVoteId($id);
    }

    /**
     * Set vote_id (the primary key)
     * @param int $vote_id
     */
    public function setVoteId($vote_id)
    {
        $this->vote_id = (int) $vote_id;
    }

    /** @inheritDoc */
    public function getId()
    {
        return $this->getVoteId();
    }

    /**
     * Get vote_id
     * @return int
     */
    public function getVoteId() {
        return $this->vote_id;
    }

    /**
     * Get survey_id
     * @return int
     */
    public function getSurveyId() {
        return $this->survey_id;
    }

    /**
     * Get teammate_id
     * @return int
     */
    public function getTeammateId() {
        return $this->teammate_id;
    }

    /**
     * Get happiness
     * @return int
     */
    public function getHappiness()
    {
        return $this->happiness;
    }

    /**
     * Get comment
     * @return string
     */
    public function getComment()
    {
        return $this->comment;
    }

    /**
     * Get undo_token
     * @return string
     */
    public function getUndoToken()
    {
        return $this->undo_token;
    }

    /** @inheritDoc */
    protected function _toArray($includeKey = true): array
    {
        return
            array_merge(
                $includeKey ? ['vote_id' => $this->getVoteId()] : [],
                [
                    'survey_id'     => $this->getSurveyId(),
                    'teammate_id'   => $this->getTeammateid(),
                    'happiness'     => $this->getHappiness(),
                    'comment'       => $this->getComment(),
                    'undo_token'    => $this->getUndoToken(),
                ]
            );
    }
    
}
