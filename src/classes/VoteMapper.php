<?php

class VoteMapper extends Mapper
{
    /**
     * Get votes
     *
     * @param $survey_id
     * @return array of VoteEntity
     */
    public function getBySurveyId($survey_id) {
        if (!filter_var($survey_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new \http\Exception\BadConversionException('"survey_id" must be an INT');
        }

        $sql = "SELECT vte.vote_id, vte.survey_id, vte.teammate_id, vte.happiness, vte.comment
            from vote vte
            where vte.survey_id = :survey_id";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['survey_id' => $survey_id]);

        $results = [];
        if($result) {
            while ($row = $stmt->fetch()) {
                $results[] = new VoteEntity($row);
            }
        }
//var_dump($results);
        return $results;
    }

    /**
     * Get one vote by its ID
     *
     * @param int $vote_id
     * @return VoteEntity
     */
    public function getById($vote_id) {
        if (!filter_var($vote_id, FILTER_SANITIZE_NUMBER_INT) && !$vote_id) {
            throw new \http\Exception\BadConversionException('"vote_id" must be an INT');
        }

        throw new \Slim\Exception\HttpNotImplementedException(__METHOD__ . '() is not implemented yet');
    }


    /**
     * Get votes for a team
     *
     * @param int $team_id
     * @return VoteEntity
     */
    public function getByTeamId($team_id) {
        if (!filter_var($team_id, FILTER_SANITIZE_NUMBER_INT) && !$team_id) {
            throw new \http\Exception\BadConversionException('"team_id" must be an INT');
        }

        throw new \Slim\Exception\HttpNotImplementedException(__METHOD__ . '() is not implemented yet');
    }

    /*
    public function save(TicketEntity $ticket) {
        $sql = "insert into tickets
            (title, description, component_id) values
            (:title, :description,
            (select id from components where component = :component))";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            "title" => $ticket->getTitle(),
            "description" => $ticket->getDescription(),
            "component" => $ticket->getComponent(),
        ]);

        if(!$result) {
            throw new Exception("could not save record");
        }
    }
    */
}
