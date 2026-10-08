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
     * Get all the teams: ROLE_TEAMS_ADMIN only (see Auth\ResourceFactory), never for the other users (#929)
     *
     * The teams the admin owns come first, favorites first.
     *
     * @param int $user_id The admin
     *
     * @return Entities
     *
     * @throws Range
     * @throws CoreException
     */
    public function getAll($user_id): Entities
    {
        if (!filter_var($user_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new Range('"user_id" must be an INT');
        }

        $sql = 'SELECT t.team_id, o.user_id, o.is_favorite, t.uuid, t.name, t.survey_pattern, t.chart_filename, t.picture_name, t.survey_wording
            from team t
            left join ownership o on o.team_id = t.team_id and o.resource = :resource and o.user_id = :user_id
               order by o.user_id is null, o.is_favorite desc, t.name, t.team_id';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => (int) $user_id, 'resource' => 'teams']);
        return $this->_hydrate($stmt);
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
     * @throws CoreException
     */
    public function getByUserId($user_id): Entities
    {
        if (!filter_var($user_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new Range('"user_id" must be an INT');
        }

        $sql = 'SELECT t.team_id, o.user_id, o.is_favorite, t.uuid, t.name, t.survey_pattern, t.chart_filename, t.picture_name, t.survey_wording
            from team t, ownership o
            where o.user_id = :user_id and o.team_id = t.team_id and o.resource = :resource
               order by o.is_favorite desc, t.name, t.team_id';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => (int) $user_id, 'resource' => 'teams']);
        return $this->_hydrate($stmt);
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

        if (!$result) {
            throw new NotFound("Team id='$team_id' does not exist");
        }

        try {
            return $this->_hydrate($stmt, true);
        } catch (NotFound $e) {
            throw new NotFound("Team id='$team_id' does not exist");
        }
    }


    /**
     * Get the teams based on domain names
     * @param \Users\entity $user
     * @return Entities
     * @throws CoreException
     * @throws Range
     * @throws Runtime
     *
     * @todo Wil: Don't forget the flag!
     */
    public function getByDomainName(\Users\entity $user): Entities
    {
        $sql = "select distinct team.*
                from ownership own, team, user u
                where resource = 'teams'
                  and own.user_id in (select user_id from user where email like :domain_name)
                  and own.team_id = team.team_id
                  and own.user_id <> :user_id
                  and own.user_id = u.user_id
                  and u.is_sharing_teams_with_peers = 1
                  and (
                      select count(o.team_id)
                      from ownership o
                      where o.team_id = team.team_id and o.user_id = :user_id
                    ) = 0
                order by name";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['user_id' => $user->getId(), 'domain_name' => '%@' . $user->getDomainName()]);

        return $this->_hydrate($stmt);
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
     * Without its content: an empty team only (its surveys, owners... block it), never in PROD.
     * With its content (an account deleted, the team's only owner): its votes, surveys, public chart links, teammates,
     * links to organizations and owners too, in PROD as well. The access log follows (cascade). The caller holds the
     * transaction, and deletes the picture file once committed.
     *
     * @param $team_id
     * @param bool $withContent
     *
     * @throws NotFound
     * @throws Runtime
     * @throws Forbidden
     * @throws Range
     */
    public function delete($team_id, bool $withContent = false): void
    {
        //--- Sanity + check it exists => NotFound
        $team = $this->getById($team_id);

        if (Env::isProd() && !$withContent) {
            throw new Forbidden('Teams cannot be deleted in PROD');
        }

        if ($withContent) {
            foreach ([
                'DELETE v FROM vote v JOIN survey s ON s.survey_id = v.survey_id WHERE s.team_id = :team_id',
                'DELETE FROM survey WHERE team_id = :team_id',
                'DELETE FROM token WHERE team_id = :team_id',
                'DELETE FROM teammate WHERE team_id = :team_id',
                'DELETE FROM organization_team WHERE team_id = :team_id',
                'DELETE FROM ownership WHERE team_id = :team_id',
            ] as $sql) {
                $this->db->prepare($sql)->execute(['team_id' => $team->getId()]);
            }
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

    /**
     * Hydrate the list of teams with the owners
     *
     * @param \PDOStatement $stmt
     * @param bool          $singleton
     * @return Entity|Entities
     *
     * @throws CoreException
     * @throws Range
     * @throws Runtime
     */
    private function _hydrate($stmt, $singleton = false)
    {
        $entities = new Entities();

        $mapperOwners = new \Ownership\Mapper($this->db);
        while ($row = $stmt->fetch()) {
            $entity = new Entity($row);
            try {
                $owners = $mapperOwners->getByTeamId($entity->getId());
                $entity->setOwners($owners);
            } catch (CoreException $e) {
                trigger_error($e->getMessage(), E_USER_WARNING);
                throw $e;
            }

            if ($singleton) {
                return $entity;
            }
            $entities->addEntity($entity);
        }

        if ($singleton) {
            //--- No entity added and we are in singleton mode => no results
            throw new NotFound("Team does not exist");
        }
        return $entities;
    }
}
