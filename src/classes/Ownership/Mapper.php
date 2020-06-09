<?php
/**
 * Class Mapper
 *
 * @package Ownership
 */

namespace Ownership;

use Core\Exception\Runtime;
use \Core\Exception\Range;

/**
 * Class Mapper
 *
 * @package Ownership
 */
class Mapper extends \Core\Mapper
{

    /**
     * Get ownerships of a user
     *
     * @param int $user_id user_id
     *
     * @return Entities
     *
     * @throws Runtime
     * @throws Range
     */
//    public function getByUserId($user_id): Entities
//    {
//        $sql = 'SELECT ownership_id, user_id, resource, team_id, organization_id
//            from ownership
//            where user_id = :user_id';
//
//        $stmt = $this->db->prepare($sql);
//        $result = $stmt->execute(['user_id' => $user_id]);
//
//        $entities = new Entities();
//        if ($result !== false) {
//            while ($row = $stmt->fetch()) {
//                $entities->addEntity(new Entity($row));
//            }
//        }
//
//        return $entities;
//    }

    /**
     * Get ownerships for a team
     *
     * @param int $team_id team_id
     *
     * @return Entities
     *
     * @throws Runtime
     * @throws Range
     */
    public function getByTeamId($team_id): Entities
    {
        $sql = 'SELECT ownership_id, user_id, resource, team_id, organization_id
            from ownership
            where team_id = :team_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['team_id' => $team_id]);

        $entities = new Entities();
        if ($result !== false) {
            while ($row = $stmt->fetch()) {
                $entities->addEntity(new Entity($row));
            }
        }

        return $entities;
    }

    /**
     * Delete roles for a given user
     *
     * @param $user_id
     * @throws Runtime
     */
//    public function deleteByUserId($user_id): void
//    {
//        $sql = 'DELETE from role
//            where user_id = :user_id';
//
//        $stmt = $this->db->prepare($sql);
//        $result = $stmt->execute(['user_id' => $user_id]);
//
//        if (!$result) {
//            throw new Runtime("Cannot delete Team #{$survey->getId()}");
//        }
//    }

    /**
     * Save roles
     *
     * @param Entities $roles
     * @return Entities
     * @throws Runtime
     */
//    public function save(Entities $roles): Entities
//    {
//        $sql = 'insert into role
//            (user_id, role) values
//            (:user_id, :role)';
//        $stmt = $this->db->prepare($sql);
//
//        /* @var $role Entity */
//        foreach ($roles as $role) {
//            $result = $stmt->execute($role->toArray(true));
//            if (!$result) {
//                throw new Runtime("Cannot delete Team #{$survey->getId()}");
//            }
//        }
//
//        return $roles;
//    }

    /**
     * Update roles
     *
     * @uses deleteByUserId()
     * @uses save()
     *
     * @param Entities $roles
     * @return Entities
     * @throws Range
     * @throws Runtime
     */
//    public function update(Entities $roles): Entities
//    {
//        $userId = null;
//        /* @var $role Entity */
//        foreach ($roles as $role) {
//            if ($userId === null) {
//                $userId = $role->getUserId();
//            } elseif ($userId !== $role->getUserId()) {
//                throw new Range('userId must be constant');
//            }
//        }
//
//        $this->deleteByUserId($userId);
//        return $this->save($roles);
//    }

}
