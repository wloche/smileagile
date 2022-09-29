<?php
/**
 * Class Mapper
 *
 * @package Roles
 */

namespace Roles;

use Core\Exception\Runtime;
use \Core\Exception\Range;

/**
 * Class Mapper
 *
 * @package Roles
 */
class Mapper extends \Core\Mapper
{

    /**
     * Get a user of a given email
     *
     * @param int $user_id user_id
     *
     * @return Entities
     *
     * @throws Runtime
     * @throws Range
     */
    public function getByUserId($user_id): Entities
    {
        $sql = 'SELECT user_id, role
            from role
            where user_id = :user_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['user_id' => $user_id]);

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
    public function deleteByUserId($user_id): void
    {
        $sql = 'DELETE from role
            where user_id = :user_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['user_id' => $user_id]);

        if (!$result) {
            throw new Runtime("Cannot delete Roles for user #{$user_id}");
        }
    }

    /**
     * Save roles
     *
     * @param Entities $roles
     * @return Entities
     * @throws Runtime
     */
    public function save(Entities $roles): Entities
    {
        $sql = 'insert into role
            (user_id, role) values
            (:user_id, :role)';
        $stmt = $this->db->prepare($sql);

        /* @var $role Entity */
        foreach ($roles as $role) {
            $result = $stmt->execute($role->toArray(true));
            if (!$result) {
                throw new Runtime("Cannot insert Role #{$role->getRole()} for user {$role->getUserId()}");
            }
        }

        return $roles;
    }

    /**
     * Update roles
     *
     * @uses deleteByUserId()
     * @uses save()
     *
     * @param int      $userId
     * @param Entities $roles
     * @return Entities
     *
     * @throws Range
     * @throws Runtime
     */
    public function update($userId, Entities $roles): Entities
    {
        /* @var $role Entity */
        foreach ($roles as $role) {
            if ($userId !== $role->getUserId()) {
                throw new Range('userId must be constant');
            }
        }

        $this->deleteByUserId($userId);
        return $this->save($roles);
    }

}
