<?php
/**
 * Class Mapper
 *
 * @package Votes
 */

namespace Votes;

use Core\Exception\Conflict;
use Core\Exception\NotImplemented;
use Core\Exception\Runtime;

/**
 * Class Mapper
 *
 * @package Votes
 */
class Mapper extends \Core\Mapper
{
    /**
     * Get votes of a given Survey
     *
     * @param int $survey_id
     *
     * @return array of Entity
     *
     * @throws \RuntimeException
     */
    public function getBySurveyId($survey_id)
    {
        if (!filter_var($survey_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new \RuntimeException('"survey_id" must be an INT');
        }

        $sql = "SELECT vte.vote_id, vte.survey_id, vte.teammate_id, vte.happiness, vte.comment, vte.undo_token
            from vote vte
            where vte.survey_id = :survey_id";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['survey_id' => $survey_id]);

        $results = [];
        if($result) {
            while ($row = $stmt->fetch()) {
                $results[] = new Entity($row);
            }
        }

        return $results;
    }

    /**
     * Get #votes of a given Survey
     *
     * @param int $survey_id
     *
     * @return int
     *
     * @throws \RuntimeException
     */
    public function getCountBySurveyId($survey_id)
    {
        if (!filter_var($survey_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new \RuntimeException('"survey_id" must be an INT');
        }

        $sql = "SELECT count(vte.vote_id) as 'nb'
            from vote vte
            where vte.survey_id = :survey_id";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['survey_id' => $survey_id]);

        if ($result) {
            $results = $stmt->fetchAll();
            if (count($results) !== 1) {
                throw new \RuntimeException('Votes for this survey cannot be fetched');
            }

            return (int) $results[0]['nb'];
        }

        return 0;
    }

    /**
     * Delete any votes for an open survey
     *
     * @param \Surveys\Entity $survey Survey
     *
     * @throws Runtime
     * @throws Conflict
     */
    public function deleteBySurveyId(\Surveys\Entity $survey)
    {
        if (!$survey->getId()) {
            throw new Runtime('"survey_id" must be an INT');
        }

        if ($survey->getIsClosed()) {
            throw new Conflict('The survey is closed, hence read only');
        }

        //--- Delete the votes
        $sql = "DELETE from vote
            where survey_id = :survey_id";
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['survey_id' => $survey->getId()]);

        if (!$result) {
            throw new Runtime("Cannot delete Votes on survey #{$survey->getId()}");
        }
    }

    /**
     * Get one vote by its ID
     *
     * @param int $vote_id
     *
     * @return Entity
     *
     * @throws \RuntimeException
     * @throws NotImplemented
     */
    public function getById($vote_id)
    {
        if (!filter_var($vote_id, FILTER_SANITIZE_NUMBER_INT) && !$vote_id) {
            throw new \RuntimeException('"vote_id" must be an INT');
        }

        throw new NotImplemented(__METHOD__ . '() is not implemented yet');
    }

    /**
     * Get votes for a team
     *
     * @param int $team_id
     *
     * @return array
     */
    public function getByTeamId($team_id): array
    {
        if (!filter_var($team_id, FILTER_SANITIZE_NUMBER_INT) && !$team_id) {
            throw new \http\Exception\BadConversionException('"team_id" must be an INT');
        }

        $sql = 'SELECT svy.survey_id, svy.name, vte.happiness, vte.comment, vte.undo_token, svy.updated_on
            from vote vte, survey svy
            where vte.survey_id = svy.survey_id and svy.team_id = :team_id and svy.is_closed = 1
            order by COALESCE(svy.valid_from, svy.created_on) desc, svy.survey_id desc, vte.happiness';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['team_id' => $team_id]);

        if ($result) {
            return $stmt->fetchAll();
        }

        return [];
    }

    /**
     * Save a Vote
     *
     * @param Entity $vote
     *
     * @return Entity
     *
     * @throws \RuntimeException
     */
    public function save(Entity $vote): Entity
    {
        $entity = clone $vote;

        $sql = "insert into vote
            (survey_id, teammate_id, happiness, comment, undo_token) values
            (:survey_id, :teammate_id, :happiness, :comment, :undo_token)";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($entity->toArray(false));

        if (!$result) {
            throw new \RuntimeException("could not save record");
        }

        $entity->setId($this->db->lastInsertId());
        return $entity;
    }

    /**
     * Update a Vote
     *
     * @param Entity $vote
     *
     * @return Entity
     */
    public function update(Entity $vote): Entity
    {
        $undo_token = $vote->getUndoToken();
        $entity = clone $vote;

        $sql = "update vote set
                    teammate_id = :teammate_id,
                    happiness = :happiness,
                    comment = :comment,
                    undo_token = :undo_token,
                    updated_on = NOW()
                where undo_token = :prior_undo_token
                and survey_id = :survey_id";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(
            $entity->toArray(false) + [ 'prior_undo_token' => $undo_token ]
        );

        if (!$result || $stmt->rowCount() !== 1) {
            throw new \RuntimeException("could not update record");
        }

        return $entity;
    }

}
