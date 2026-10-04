<?php
/**
 * Class Mapper
 *
 * @package Surveys
 */

namespace Surveys;

use Core\Env;
use Core\Exception\Forbidden;
use Core\Exception\NotFound;
use Core\Exception\Range;
use Core\Exception\Runtime;

/**
 * Class Mapper
 *
 * @package Surveys
 */
class Mapper extends \Core\Mapper
{

    /** @var int Default limit */
    public const int DEFAULT_LIMIT = 10;

    /**
     * Get last n closed surveys
     *
     * @param int $team_id
     * @param bool|null $is_closed
     * @param int $limit
     *
     * @return array of Entity
     *
     * @throws Range
     */
    public function getByTeamId($team_id, $is_closed = null, int $limit = self::DEFAULT_LIMIT): array
    {
        if (!filter_var($team_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new Range('"team_id" must be an INT');
        }
        if (!$limit = filter_var($limit, FILTER_SANITIZE_NUMBER_INT)) {
            throw new Range('"last" must be an INT');
        }

        $sql = 'SELECT svy.survey_id, svy.uuid, svy.name, svy.team_id,
                COALESCE(svy.valid_from, svy.created_on) as valid_from,
                COALESCE(svy.valid_to, svy.updated_on) as valid_to,
                svy.is_anonymous, svy.is_closed
            from survey svy
            where svy.team_id = :team_id'
            . (($is_closed !== null)?' and svy.is_closed = :is_closed':'')
            . " order by COALESCE(svy.valid_from, svy.created_on) desc, survey_id desc
            limit $limit";

//        $sql = "SELECT svy.survey_id, svy.valid_from, svy.uuid, svy.name, svy.is_anonymous, svy.team_id, svy.valid_to, svy.valid_from, svy.is_anonymous, svy.is_closed
//                    , @curRank := @curRank - 1 AS rank
//            from survey svy, (SELECT @curRank := 11) r
//            where svy.team_id = :team_id and svy.is_closed = :is_closed
//            order by svy.valid_from desc
//            limit $last";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(
            array_merge(
                ($is_closed !== null)?['is_closed' => $is_closed]:[],
                ['team_id' => $team_id]
            )
        );

        $results = [];
        if ($result) {
            while ($row = $stmt->fetch()) {
                $results[] = new Entity($row);
            }
        }
        return array_reverse($results);
    }

    /**
     * Get last n closed surveys of an organization (aggregation of teams)
     *
     * @param \Organizations\Entity $organization
     * @param bool|null $is_closed
     * @param int $limit
     * @param int $daysBefore
     * @return array of Entity
     *
     * @throws Range
     */
    public function getByOrganizationId(\Organizations\Entity $organization, $is_closed = null, int $limit = self::DEFAULT_LIMIT, int $daysBefore = 2): array
    {
        if (!filter_var($organization->getId(), FILTER_SANITIZE_NUMBER_INT)) {
            throw new Range('"id" must be an INT');
        }
        if (!$limit = filter_var($limit, FILTER_SANITIZE_NUMBER_INT)) {
            throw new Range('"limit" must be an INT');
        }
        $daysBefore = (int) $daysBefore;
        if ($daysBefore < 0) {
            throw new Range('"daysBefore" must be an INT >= 0');
        }

        $sql = "SELECT svy.survey_id, svy.uuid, svy.name, svy.team_id, svy.valid_to,
                       svy.valid_from, svy.is_anonymous, svy.is_closed,
                       DATE_FORMAT(DATE_SUB(COALESCE(svy.valid_from, svy.created_on),INTERVAL $daysBefore DAY), '%Y.%v') as survey_year_week
                from survey svy, organization_team orgteam
                where orgteam.organization_id = :organization_id
                  and svy.team_id = orgteam.team_id"
            . (($is_closed !== null)?' and svy.is_closed = :is_closed':'')
            . " order by COALESCE(svy.valid_from, svy.created_on) desc, survey_id desc";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(
            array_merge(
                ($is_closed !== null)?['is_closed' => $is_closed]:[],
                ['organization_id' => $organization->getId()]
            )
        );

        $results = [];
        if ($result) {
            while ($row = $stmt->fetch()) {
                $yw = $row['survey_year_week'];
                if ($organization->getAggregatedWeeks() > 1) {
                    list($year, $week) = explode('.', $yw);
                    $week = (int) $week - 1;
                    $week = ((int) ($week / $organization->getAggregatedWeeks()))
                          * $organization->getAggregatedWeeks()
                          + 1;
                    $yw = $year . '.' . sprintf('%02d', $week);
                }
                $results[$yw][] = new Entity($row);
            }
        }

        //--- Apply the limit on the aggregated surveys per sprint
        while (count($results) > $limit) {
            array_pop($results);
        }

        return array_reverse($results);
    }

    /**
     * Get the last (opened or closed) survey for a given team
     *
     * @param int $team_id
     * @param bool $is_closed
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     */
    public function getLast($team_id, $is_closed = true): Entity
    {
        if (!filter_var($team_id, FILTER_VALIDATE_INT) || $team_id <= 0) {
            throw new Range('"team_id" must be an INT >0');
        }
        $is_closed = filter_var($is_closed, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($is_closed === null) {
            throw new Range('"is_closed" must be a BOOL');
        }

        $sql = 'select *
                from survey
                where is_closed = :is_closed and team_id = :team_id
                order by updated_on desc, team_id desc
                limit 1';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['team_id' => $team_id, 'is_closed' => (int) $is_closed]);

        if ($result) {
            $res = $stmt->fetch();
            if ($res !== false) {
                return (new Entity($res));
            }
        }

        throw new NotFound("No surveys info for team #$team_id");
    }

    /**
     * Get various statistics on the surveys for a given team
     *
     * - closed: Count of closed surveys
     * -- min_on_closed: Minimum amount of votes on closed surveys
     * -- max_on_closed: Maximum amount of votes on closed surveys
     * -- avg_on_closed: Average amount of votes on closed surveys
     * -- the closed surveys without votes count for 0
     * - opened: Count of opened surveys
     * -- votes_on_opened: Count of votes on opened surveys
     *
     * @param int $team_id
     * @return array
     *
     * @throws NotFound
     */
    public function getStatisticsByTeamId($team_id): array
    {
        $sql = "select sc.count as 'closed', so.count as 'opened', nbVotes.count as 'votes_on_opened'
                    , statsVotes.minVotes as 'min_on_closed', statsVotes.maxVotes as 'max_on_closed', round(statsVotes.avgVotes, 1) as 'avg_on_closed'
                from team t
                left outer join (
                         select count(survey_id) as 'count', team_id
                         from survey
                         where is_closed = 1 and team_id = :team_id
                     ) sc ON (sc.team_id = t.team_id)
                left outer join (
                    select count(survey_id) as 'count', team_id
                    from survey
                    where is_closed = 0 and team_id = :team_id
                ) so ON (so.team_id = t.team_id)
                left outer join (
                    select count(vote_id) as 'count', team_id
                    from vote v, survey s
                    where is_closed = 0 and v.survey_id = s.survey_id and team_id = :team_id
                ) nbVotes ON (nbVotes.team_id = t.team_id)
                left outer join (
                    select max(nbVotes) as maxVotes, min(nbVotes) as minVotes, avg(nbVotes) as avgVotes, team_id
                    from (
                             select count(v.vote_id) as nbVotes, s.team_id
                             from survey s
                                  left join vote v on v.survey_id = s.survey_id
                             where s.is_closed = 1 and s.team_id = :team_id
                             group by s.survey_id, s.team_id
                         ) statsVotes
                    group by statsVotes.team_id
                ) statsVotes ON (statsVotes.team_id = t.team_id)
                where t.team_id = :team_id";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['team_id' => $team_id]);

        if ($result) {
            $res = $stmt->fetch();
            if ($res !== false) {
                return $res;
            }
        }

        throw new NotFound("No surveys info for team #$team_id");
    }

    /**
     * Get the closed surveys and how many votes per survey, for a given team
     *
     * @param int $team_id
     * @return array
     *
     * @throws NotFound
     */
    public function getClosedByTeamWithNbVotes($team_id): array
    {
        $sql = 'select s.survey_id, s.uuid, s.name, s.created_on, count(v.vote_id) as nbVotes
                from survey s left outer join vote v on s.survey_id = v.survey_id
                where s.team_id = :team_id
                and s.is_closed = :is_closed
                group by s.survey_id
                order by s.created_on, s.survey_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['team_id' => $team_id, 'is_closed' => 0]);

        if ($result) {
            $res = $stmt->fetchAll();
            if ($res !== false) {
                return $res;
            }
        }

        throw new NotFound("No surveys info for team #$team_id");
    }

    /**
     * Get one survey by its ID
     *
     * @param int $survey_id
     * @return Entity
     *
     * @throws Range
     * @throws NotFound
     */
    public function getById($survey_id) {
        if (!filter_var($survey_id, FILTER_SANITIZE_NUMBER_INT) && !$survey_id) {
            throw new Range('"team_id" must be an INT');
        }

        $sql = 'SELECT svy.survey_id, svy.uuid, svy.name, svy.team_id, svy.valid_to,
                svy.valid_from, svy.is_anonymous, svy.is_closed
            from survey svy
            where svy.survey_id = :survey_id';
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['survey_id' => $survey_id]);

        if ($result) {
            $res = $stmt->fetch();
            if ($res !== false) {
                return new Entity($res);
            }
        }
        throw new NotFound("Survey survey_id='$survey_id' does not exist");
    }

    /**
     * Get one survey by its UUID
     *
     * @param string $uuid
     * @return Entity
     *
     * @throws NotFound
     */
    public function getByUuid($uuid)
    {
        $sql = 'SELECT svy.survey_id, svy.uuid, svy.name, svy.team_id, svy.valid_to,
                svy.valid_from, svy.is_anonymous, svy.is_closed
            from survey svy
            where svy.uuid = :uuid';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['uuid' => $uuid]);

        if ($result) {
            $res = $stmt->fetch();
            if ($res !== false) {
                return new Entity($res);
            }
        }

        throw new NotFound("Survey uuid='$uuid' does not exist");
    }

    /**
     * Save
     *
     * @param Entity $survey
     * @return Entity
     *
     * @throws Runtime
     */
    public function save(Entity $survey) {
        $entity = clone $survey;

        $sql = 'insert into survey
            (uuid, name, team_id, valid_to, valid_from, is_anonymous, is_closed) values
            (:uuid, :name, :team_id, :valid_to, :valid_from, :is_anonymous, :is_closed)';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($entity->toArray(false));

        if (!$result) {
            trigger_error(
                "Cannot save the Survey #{$survey->getId()}, Error: {$stmt->errorInfo()}",
                E_USER_WARNING
            );
            throw new Runtime("Cannot save the Survey");
        }

        $entity->setId($this->db->lastInsertId());
        return $entity;
    }

    /**
     *  Update
     *
     * @param Entity $survey
     *
     * @throws Runtime
     */
    public function update(Entity $survey) {
        $sql = 'update survey
            set uuid = :uuid, name = :name, team_id = :team_id,
            valid_from = :valid_from, valid_to = :valid_to,
            is_anonymous = :is_anonymous, is_closed = :is_closed
            where survey_id = :survey_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($survey->toArray());

        if (!$result) {
            trigger_error(
                "Cannot update the Survey #{$survey->getId()}, Error: {$stmt->errorInfo()}",
                E_USER_WARNING
            );
            throw new Runtime("Cannot update the Survey");
        }
    }

    /**
     * Delete a Survey
     *
     * @param Entity $survey
     *
     * @throws Runtime
     */
    public function delete(Entity $survey):void
    {
        //--- Delete the team
        $sql = "DELETE from survey
            where survey_id = :survey_id";
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['survey_id' => $survey->getId()]);

        if (!$result) {
            trigger_error(
                "Cannot delete the Survey #{$survey->getId()}, Error: {$stmt->errorInfo()}",
                E_USER_WARNING
            );
            throw new Runtime("Cannot delete the Survey");
        }
    }

}
