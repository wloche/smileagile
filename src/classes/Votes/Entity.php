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
    /** @var int */
    protected $vote_id;
    /** @var int */
    protected $survey_id;
    /** @var int */
    protected $teammate_id;
    /** @var int */
    protected $happiness;
    /** @var string */
    protected $comment;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     */
    public function __construct(array $data) {
        // no id if we're creating
        if (isset($data['vote_id'])) {
            $this->vote_id = $data['vote_id'];
        }

        if (!array_key_exists('happiness', $data)) {
            throw new \OutOfBoundsException('Happiness is mandatory');
        }

        $this->survey_id   = @$data['survey_id'];
        $this->teammate_id = @$data['teammate_id'];
        $this->happiness   = $data['happiness'];
        $this->comment     = @$data['comment'];
    }

    /** @inheritDoc */
    public function getId()
    {
        return $this->getVoteId();
    }

    /**#@+ Setter */
    public function setId($id)
    {
        $this->setVoteId($id);
    }

    public function setVoteId($vote_id) {
        return $this->vote_id = (int) $vote_id;
    }
    /**#@- */

    /**#@+ Getter */
    public function getVoteId() {
        return $this->vote_id;
    }

    public function getSurveyId() {
        return $this->survey_id;
    }

    public function getTeammateId() {
        return $this->teammate_id;
    }

    public function getHappiness()
    {
        return $this->happiness;
    }

    public function getComment()
    {
        return $this->comment;
    }
    /**#@- */

    /** @inheritDoc */
    public function toArray($includeKey = true)
    {
        return
            array_merge(
                $includeKey ? ['vote_id' => $this->getVoteId()] : [],
                [
                    'survey_id'     => $this->getSurveyId(),
                    'teammate_id'   => $this->getTeammateid(),
                    'happiness'     => $this->getHappiness(),
                    'comment'       => $this->getComment(),
                ]
            );
    }
    
}
