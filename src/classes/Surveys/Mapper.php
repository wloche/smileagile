<?php
/**
 * Class Mapper
 *
 * @package Surveys
 */

namespace Surveys;

/**
 * Class Mapper
 *
 * @package Surveys
 */
class Mapper extends \Core\Mapper
{
    /**
     * Get last n closed surveys
     *
     * @param $team_id
     * @return array of Entity
     *
     * @throws \OutOfBoundsException
     */
    public function getByTeamId($team_id, $last = 10) {
        if (!filter_var($team_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new \OutOfBoundsException('"team_id" must be an INT');
        }
        if (!$last = filter_var($last, FILTER_SANITIZE_NUMBER_INT)) {
            throw new \OutOfBoundsException('"last" must be an INT');
        }

        $sql = "SELECT svy.survey_id, svy.uuid, svy.name, svy.team_id, svy.valid_to,
                svy.valid_from, svy.is_anonymous, svy.is_closed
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
        if ($result) {
            while ($row = $stmt->fetch()) {
                $results[] = new Entity($row);
            }
        }
        return array_reverse($results);
    }

    /**
     * Get one survey by its ID
     *
     * @param int $survey_id
     * @return Entity
     *
     * @throws \OutOfBoundsException
     * @throws \RuntimeException
     */
    public function getById($survey_id) {
        if (!filter_var($survey_id, FILTER_SANITIZE_NUMBER_INT) && !$survey_id) {
            throw new \OutOfBoundsException('"team_id" must be an INT');
        }

        $sql = "SELECT svy.survey_id, svy.uuid, svy.name, svy.team_id, svy.valid_to,
                svy.valid_from, svy.is_anonymous, svy.is_closed
            from survey svy
            where svy.survey_id = :survey_id";
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['survey_id' => $survey_id]);

        if ($result) {
            $res = $stmt->fetch();
            if ($res !== false) {
                return new Entity($res);
            }
        }
        throw new \RuntimeException("Survey survey_id='$survey_id' does not exist");
    }

    /**
     * Get one survey by its UUID
     *
     * @param string $uuid
     * @return Entity
     *
     * @throws RuntimeException
     */
    public function getByUuid($uuid) {
        $sql = "SELECT svy.survey_id, svy.uuid, svy.name, svy.team_id, svy.valid_to,
                svy.valid_from, svy.is_anonymous, svy.is_closed
            from survey svy
            where svy.uuid = :uuid";
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['uuid' => $uuid]);

        if ($result) {
            $res = $stmt->fetch();
            if ($res !== false) {
                return new Entity($res);
            }
        }

        throw new \RuntimeException("Survey uuid='$uuid' does not exist");
    }

    /**
     * Save
     *
     * @param Entity $survey
     * @return Entity
     *
     * @throws \RuntimeException
     */
    public function save(Entity $survey) {
        $entity = clone $survey;

        $sql = "insert into survey
            (uuid, name, team_id, valid_to, valid_from, is_anonymous, is_closed) values
            (:uuid, :name, :team_id, :valid_to, :valid_from, :is_anonymous, :is_closed)";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($entity->toArray(false));

        if (!$result) {
            throw new \RuntimeException("could not save record: {$stmt->errorInfo()}");
        }

        $entity->setId($this->db->lastInsertId());
        return $entity;
    }

    /**
     *  Update
     *
     * @param Entity $survey
     *
     * @throws \RuntimeException
     */
    public function update(Entity $survey) {
        $sql = "update survey
            set uuid = :uuid, name = :name, team_id = :team_id,
            valid_from = :valid_from, valid_to = :valid_to,
            is_anonymous = :is_anonymous, is_closed = :is_closed
            where survey_id = :survey_id";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($survey->toArray());

        if (!$result) {
            throw new \RuntimeException("could not save record: {$stmt->errorInfo()}");
        }
    }

}
