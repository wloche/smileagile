<?php

class TeamMapper extends Mapper
{
    /**
     * Get surveys
     *
     * @param $team_id
     * @return array of TeamEntity
     */
    public function get() {
        $sql = "SELECT t.team_id, t.user_id, t.uuid, t.name
            from team t";
        $stmt = $this->db->query($sql);

        $results = [];
        if($stmt) {
            while ($row = $stmt->fetch()) {
                $results[] = new TeamEntity($row);
            }
        }
        return $results;
    }

    /**
     * Get one team by its ID
     *
     * @param int $team_id
     * @return TeamEntity
     *
     * @throws \http\Exception\BadConversionException
     */
    public function getById($team_id) {
        if (!filter_var($team_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new \http\Exception\BadConversionException('"team_id" must be an INT');
        }

        $sql = "SELECT t.team_id, t.user_id, t.uuid, t.name
            from team t
            where t.team_id = :team_id";
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['team_id' => (int) $team_id]);

        if($result) {
            return new TeamEntity($stmt->fetch());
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
