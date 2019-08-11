<?php

class SurveyMapper extends Mapper
{
    /**
     * Get last n closed surveys
     *
     * @param $team_id
     * @return array of SurveyEntity
     */
    public function getByTeamId($team_id, $last = 10) {
        if (!filter_var($team_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new \http\Exception\BadConversionException('"team_id" must be an INT');
        }
        if (!$last = filter_var($last, FILTER_SANITIZE_NUMBER_INT)) {
            throw new \http\Exception\BadConversionException('"last" must be an INT');
        }

        $sql = "SELECT svy.survey_id, svy.valid_from, svy.uuid, svy.name, svy.is_anonymous, svy.team_id, svy.valid_to, svy.valid_from, svy.is_anonymous, svy.is_closed
            from survey svy
            where svy.team_id = :team_id and svy.is_closed = :is_closed
            order by svy.valid_from desc, survey_id desc
            limit $last";

//        $sql = "SELECT svy.survey_id, svy.valid_from, svy.uuid, svy.name, svy.is_anonymous, svy.team_id, svy.valid_to, svy.valid_from, svy.is_anonymous, svy.is_closed
//                    , @curRank := @curRank - 1 AS rank
//            from survey svy, (SELECT @curRank := 11) r
//            where svy.team_id = :team_id and svy.is_closed = :is_closed
//            order by svy.valid_from desc
//            limit $last";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['team_id' => $team_id, 'is_closed' => true]);

        $results = [];
        if($result) {
            while ($row = $stmt->fetch()) {
                $results[] = new SurveyEntity($row);
            }
        }
        return array_reverse($results);
    }

    /**
     * Get one survey by its ID
     *
     * @param int $survey_id
     * @return SurveyEntity
     */
    public function getById($survey_id) {
        if (!filter_var($survey_id, FILTER_SANITIZE_NUMBER_INT) && !$survey_id) {
            throw new \http\Exception\BadConversionException('"team_id" must be an INT');
        }

        $sql = "SELECT svy.survey_id, svy.valid_from, svy.uuid, svy.name, svy.is_anonymous, svy.team_id, svy.valid_to, svy.valid_from, svy.is_anonymous, svy.is_closed
            from survey svy
            where svy.survey_id = :survey_id";
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['survey_id' => $survey_id]);

        if($result) {
            return new SurveyEntity($stmt->fetch());
        }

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
