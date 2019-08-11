<?php

class SurveyEntity
{
    protected $survey_id;
    protected $uuid;
    protected $name;
    protected $is_anonymous;
    protected $is_closed;
    protected $team_id;
    protected $valid_from;
    protected $valid_to;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     */
    public function __construct(array $data) {
        // no id if we're creating
        if(isset($data['survey_id'])) {
            $this->survey_id = $data['survey_id'];
        }

        $this->uuid = $data['uuid'];
        $this->name = $data['name'];
        $this->is_anonymous = $data['is_anonymous'];
        $this->is_closed = $data['is_closed'];
        $this->team_id = $data['team_id'];
        $this->valid_from = $data['valid_from'];
        $this->valid_to = $data['valid_to'];
    }

    public function getSurveyId() {
        return $this->survey_id;
    }

    public function getUuid() {
        return $this->uuid;
    }

    public function getName() {
        return $this->name;
    }

    public function getIsAnonymous() {
        return $this->is_anonymous;
    }

    public function getIsClosed() {
        return $this->is_closed;
    }

    public function getTeamId()
    {
        return $this->team_id;
    }

    public function getValidFrom()
    {
        return $this->valid_from;
    }

    public function getValidTo()
    {
        return $this->valid_to;
    }


    public function toArray()
    {
        return [
            'survey_id'     => $this->getSurveyId(),
            'uuid'          => $this->getUuid(),
            'name'          => $this->getName(),
            'is_anonymous'  => $this->getIsAnonymous(),
            'is_closed'     => $this->getIsClosed(),
            'team_id'       => $this->getTeamId(),
            'valid_from'    => $this->getValidFrom(),
            'valid_to'      => $this->getValidTo()
        ];
    }
    
    public function toJson()
    {
        return json_encode($this->toArray());
    }
}
