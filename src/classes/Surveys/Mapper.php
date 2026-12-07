<?php
/**
 * Class Mapper
 *
 * @package Surveys
 */

declare(strict_types=1);

namespace Surveys;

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
     * A survey's date, in SQL: its start, else its creation (always set). It orders a team's surveys and places them in
     * an organization's periods; the MCP tools return it
     *
     * @param string $alias The survey table's alias
     *
     * @return string
     */
    public static function dateSql(string $alias): string
    {
        return "COALESCE($alias.valid_from, $alias.created_on)";
    }

    /**
     * Get last n closed surveys
     *
     * @param int $team_id
     * @param bool|null $is_closed Null: open and closed
     * @param int $limit
     *
     * @return Entity[]
     *
     * @throws Range The limit not positive
     */
    public function getByTeamId(int $team_id, ?bool $is_closed = null, int $limit = self::DEFAULT_LIMIT): array
    {
        //--- In the query's text: a number above 0 only
        if ($limit <= 0) {
            throw new Range('"limit" must be positive');
        }

        $sql = 'SELECT svy.survey_id, svy.uuid, svy.name, svy.team_id,
                ' . self::dateSql('svy') . ' as valid_from,
                COALESCE(svy.valid_to, svy.updated_on) as valid_to,
                svy.is_anonymous, svy.is_closed
            from survey svy
            where svy.team_id = :team_id'
            . (($is_closed !== null)?' and svy.is_closed = :is_closed':'')
            . " order by " . self::dateSql('svy') . " desc, survey_id desc
            limit $limit";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(
            array_merge(
                ($is_closed !== null) ? ['is_closed' => (int) $is_closed] : [],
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
    public function getStatisticsByTeamId(int $team_id): array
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
     * Get one survey by its ID
     *
     * @param int $survey_id
     * @return Entity
     *
     * @throws NotFound
     */
    public function getById(int $survey_id): Entity
    {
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
    public function getByUuid(string $uuid): Entity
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
    public function save(Entity $survey): Entity
    {
        $entity = clone $survey;

        $sql = 'insert into survey
            (uuid, name, team_id, valid_to, valid_from, is_anonymous, is_closed) values
            (:uuid, :name, :team_id, :valid_to, :valid_from, :is_anonymous, :is_closed)';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($entity->toArray(false));

        if (!$result) {
            trigger_error(
                "Cannot save the Survey, Error: " . implode(' ', $stmt->errorInfo()),
                E_USER_WARNING
            );
            throw new Runtime("Cannot save the Survey");
        }

        $entity->setId((int) $this->db->lastInsertId());
        return $entity;
    }

    /**
     *  Update
     *
     * @param Entity $survey
     *
     * @throws Runtime
     */
    public function update(Entity $survey): void
    {
        $sql = 'update survey
            set uuid = :uuid, name = :name, team_id = :team_id,
            valid_from = :valid_from, valid_to = :valid_to,
            is_anonymous = :is_anonymous, is_closed = :is_closed
            where survey_id = :survey_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($survey->toArray());

        if (!$result) {
            trigger_error(
                "Cannot update the Survey #{$survey->getId()}, Error: " . implode(' ', $stmt->errorInfo()),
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
    public function delete(Entity $survey): void
    {
        //--- Delete the team
        $sql = "DELETE from survey
            where survey_id = :survey_id";
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['survey_id' => $survey->getId()]);

        if (!$result) {
            trigger_error(
                "Cannot delete the Survey #{$survey->getId()}, Error: " . implode(' ', $stmt->errorInfo()),
                E_USER_WARNING
            );
            throw new Runtime("Cannot delete the Survey");
        }
    }

}
