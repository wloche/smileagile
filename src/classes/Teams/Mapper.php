<?php
/**
 * Class Mapper
 *
 * @package Teams
 */

namespace Teams;

use \Core\Exception\NotFound;

/**
 * Class Mapper
 *
 * @package Teams
 */
class Mapper extends \Core\Mapper
{
    /**
     * Get surveys
     *
     * @return array of Entity
     */
    public function get()
    {
        $sql = "SELECT t.team_id, t.user_id, t.uuid, t.name
            from team t";
        $stmt = $this->db->query($sql);

        $results = [];
        if ($stmt) {
            while ($row = $stmt->fetch()) {
                $results[] = new Entity($row);
            }
        }

        return $results;
    }

    /**
     * Get one team by its ID
     *
     * @param int $team_id
     *
     * @return Entity
     *
     * @throws NotFound
     */
    public function getById($team_id)
    {
        if (!filter_var($team_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new \http\Exception\BadConversionException('"team_id" must be an INT');
        }

        $sql = "SELECT t.team_id, t.user_id, t.uuid, t.name
            from team t
            where t.team_id = :team_id";
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['team_id' => (int) $team_id]);

        if ($result) {
            $res = $stmt->fetch();
            if ($res !== false) {
                return new Entity($res);
            }
        } else {
            die($stmt->errorCode());
        }

        throw new NotFound("Team id='$team_id' does not exist");
    }

}
