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
