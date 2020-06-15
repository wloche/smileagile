<?php
/**
 * Class Mapper
 *
 * @package Organizations
 */

namespace Organizations;

use \Core\Exception\Forbidden;
use \Core\Exception\NotFound;
use \Core\Exception\Runtime;
use \Core\Exception\Range;

/**
 * Class Mapper
 *
 * @package Organizations
 */
class Mapper extends \Core\Mapper
{
    /**
     * Get organizations
     *
     * @return array of Entity
     *
     * @throws Range
     */
    public function get(): array
    {
        $sql = 'SELECT organization_id, user_id, uuid, name, day_shift, chart_filename
            from organization';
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
     * Get organizations by a user ID
     *
     * @param int $user_id
     *
     * @return Entities
     *
     * @throws NotFound
     * @throws Range
     */
    public function getByUserId($user_id): Entities
    {
        if (!filter_var($user_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new Range('"user_id" must be an INT');
        }

        $sql = 'SELECT organization_id, user_id, uuid, name, day_shift, chart_filename
            from organization
            where user_id = :user_id
            order by name, organization_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['user_id' => (int) $user_id]);
        if (!$result) {
            throw new NotFound("Team w/ user_id='$user_id' does not exist");
        }

        $entities = new Entities();
        if ($result !== false) {
            while ($row = $stmt->fetch()) {
                $entities->addEntity(new Entity($row));
            }
        }

        return $entities;
    }

    /**
     * Get one organization by its ID
     *
     * @param int $organization_id
     *
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     */
    public function getById($organization_id): Entity
    {
        if (!filter_var($organization_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new Range('"organization_id" must be an INT');
        }

        $sql = 'SELECT organization_id, user_id, uuid, name, day_shift, chart_filename
            from organization
            where organization_id = :organization_id';
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['organization_id' => (int) $organization_id]);

        if ($result) {
            $res = $stmt->fetch();
            if ($res !== false) {
                return new Entity($res);
            }
        }

        throw new NotFound("organization_id='$organization_id' does not exist");
    }

    /**
     * Get the teams from an organization
     *
     * @param Entity $organization
     * @return \Teams\Entities
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception
     */
    public function getTeams(Entity $organization): \Teams\Entities
    {
        $sql = 'SELECT team_id
            from organization_team
            where organization_id = :organization_id';
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['organization_id' => (int) $organization->getId()]);

        $teamsMapper = new \Teams\Mapper($this->db);

        $entities = new \Teams\Entities();
        if ($result !== false) {
            while ($row = $stmt->fetch()) {
                $entities->addEntity($teamsMapper->getById($row['team_id']));
            }
        }

        return $entities;
    }

    /**
     * Save an organizations
     *
     * @param Entity $organization
     *
     * @return Entity
     *
     * @throws Runtime
     */
//    public function save(Entity $organization): Entity
//    {
//        $entity = clone $organization;
//
//        $sql = 'insert into team
//            (user_id, uuid, name, picture_name, survey_pattern, chart_filename) values
//            (:user_id, :uuid, :name, :picture_name, :survey_pattern, :chart_filename)';
//
//        $stmt = $this->db->prepare($sql);
//        $result = $stmt->execute($entity->toArray(false));
//
//        if (!$result) {
//            throw new Runtime('Could not save record');
//        }
//
//        $entity->setId($this->db->lastInsertId());
//        return $entity;
//    }

    /**
     * Update an organization
     *
     * @param Entity $organization
     *
     * @return Entity
     *
     * @throws Runtime
     */
    public function update(Entity $organization): Entity
    {
        $entity = clone $organization;

        $sql = 'update organization
                set name = :name,
                    day_shift = :day_shift,
                    chart_filename = :chart_filename
                where organization_id = :organization_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($entity->toArray(true, ['name', 'day_shift', 'organization_id', 'chart_filename']));

        if (!$result) {
            throw new Runtime('Could not update the organization');
        }

        return $entity;
    }

    /**
     * Delete an organizations
     *
     * @param $organization_id
     *
     * @throws NotFound
     * @throws Runtime
     * @throws Forbidden
     * @throws Range
     */
//    public function delete($organization_id): void
//    {
//        //--- Sanity + check it exists => NotFound
//        $organization = $this->getById($organization_id);
//
//        if (!Env::isDev()) {
//            throw new Forbidden('Teams cannot only be deleted in DEV');
//        }
//
//        //--- Delete the team
//        $sql = 'DELETE from team
//            where team_id = :team_id';
//        $stmt = $this->db->prepare($sql);
//        $result = $stmt->execute(['team_id' => $organization->getId()]);
//
//        if (!$result) {
//            throw new Runtime("Cannot delete Team #{$organization->getId()}");
//        }
//    }

}
