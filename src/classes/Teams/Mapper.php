<?php
/**
 * Class Mapper
 *
 * @package Teams
 */

namespace Teams;

use \Core\Env;
use \Core\Exception\Forbidden;
use \Core\Exception\NotFound;
use \Core\Exception\Runtime;
use \Core\Exception\Range;
use \Core\Exception as CoreException;

/**
 * Class Mapper
 *
 * @package Teams
 */
class Mapper extends \Core\Mapper
{
    /**
     * Get teams
     *
     * @return array of Entity
     *
     * @throws Range
     */
    public function get(): array
    {
        $sql = 'SELECT t.team_id, t.uuid, t.name, t.survey_pattern, t.chart_filename, t.picture_name, t.survey_wording
            from team t';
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
     * Get teams
     *
     * @param int $user_id
     *
     * @return Entities
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     * @throws CoreException
     */
    public function getByUserId($user_id): Entities
    {
        if (!filter_var($user_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new Range('"user_id" must be an INT');
        }

        $sql = 'SELECT t.team_id, o.user_id, t.uuid, t.name, t.survey_pattern, t.chart_filename, t.picture_name, t.survey_wording
            from team t, ownership o
            where o.user_id = :user_id and o.team_id = t.team_id and o.resource = :resource';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['user_id' => (int) $user_id, 'resource' => 'teams']);
        if (!$result) {
            throw new NotFound("Team w/ user_id='$user_id' does not exist");
        }

        $entities = new Entities();

        if ($result !== false) {
            try {
                $mapperOwners = new \Ownership\Mapper($this->db);
            } catch (CoreException $e) {
                trigger_error($e->getMessage(), E_USER_WARNING);
                throw $e;
            }

            while ($row = $stmt->fetch()) {
                $entity = new Entity($row);
                try {
                    $owners = $mapperOwners->getByTeamId($entity->getId());
                    $entity->setOwners($owners);
                } catch (CoreException $e) {
                    trigger_error($e->getMessage(), E_USER_WARNING);
                    throw $e;
                }
                $entities->addEntity($entity);
            }
        }

        return $entities;
    }

    /**
     * Get one team by its ID
     *
     * @param int $team_id
     *
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     * @throws CoreException
     */
    public function getById($team_id): Entity
    {
        if (!filter_var($team_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new Range('"team_id" must be an INT');
        }

        $sql = 'SELECT t.team_id, t.uuid, t.name, t.survey_pattern, t.chart_filename, t.picture_name, t.survey_wording
            from team t
            where t.team_id = :team_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['team_id' => (int) $team_id]);

        if ($result) {
            $res = $stmt->fetch();
            if ($res !== false) {
                $entity = new Entity($res);
                try {
                    $mapperOwners = new \Ownership\Mapper($this->db);
                    $owners = $mapperOwners->getByTeamId($entity->getId()); //->addTo($entity);
                    $entity->setOwners($owners);
                } catch (CoreException $e) {
                    trigger_error($e->getMessage(), E_USER_WARNING);
                    throw $e;
                }
                return $entity;
            }
        }

        throw new NotFound("Team id='$team_id' does not exist");
    }

    /**
     * Save a Team
     *
     * @param Entity $team
     *
     * @return Entity
     *
     * @throws Runtime
     */
    public function save(Entity $team): Entity
    {
        $entity = clone $team;

        $sql = 'insert into team
            (uuid, name, picture_name, survey_pattern, chart_filename, survey_wording) values
            (:uuid, :name, :picture_name, :survey_pattern, :chart_filename, :survey_wording)';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($entity->toArray(false));

        if (!$result) {
            throw new Runtime('Could not save record');
        }

        $entity->setId($this->db->lastInsertId());
        return $entity;
    }

    /**
     * Update a Team
     *
     * @param Entity $team
     *
     * @return Entity
     *
     * @throws Runtime
     */
    public function update(Entity $team): Entity
    {
        $entity = clone $team;

        $sql = 'update team
                set name = :name,
                    survey_pattern = :survey_pattern,
                    chart_filename = :chart_filename,
                    survey_wording = :survey_wording
                where team_id = :team_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($entity->toArray(true, ['name', 'survey_pattern', 'team_id', 'chart_filename', 'survey_wording']));

        if (!$result) {
            throw new Runtime('Could not update the team');
        }

        return $entity;
    }

    /**
     * Update a Team's picture
     *
     * @param Entity $team
     *
     * @return Entity
     *
     * @throws Runtime
     */
    public function updatePicture(Entity $team): Entity
    {
        $entity = clone $team;

        $sql = 'update team
                set picture_name = :picture_name
                where team_id = :team_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($entity->toArray(true, ['team_id', 'picture_name']));

        if (!$result) {
            throw new Runtime('Could not update the picture_name on the team');
        }

        return $entity;
    }

    /**
     * Delete a Team
     *
     * @param $team_id
     *
     * @throws NotFound
     * @throws Runtime
     * @throws Forbidden
     * @throws Range
     */
    public function delete($team_id): void
    {
        //--- Sanity + check it exists => NotFound
        $team = $this->getById($team_id);

        if (!Env::isDev()) {
            throw new Forbidden('Teams cannot only be deleted in DEV');
        }

        //--- Delete the team
        $sql = 'DELETE from team
            where team_id = :team_id';
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['team_id' => $team->getId()]);

        if (!$result) {
            throw new Runtime("Cannot delete Team #{$team->getId()}");
        }
    }

}
