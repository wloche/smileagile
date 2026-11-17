<?php
/**
 * Class Mapper
 *
 * @package Roles
 */

declare(strict_types=1);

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
     * Get the roles of a user
     *
     * @param int $user_id user_id
     *
     * @return Entities
     *
     * @throws Runtime
     * @throws Range
     */
    public function getByUserId(int $user_id): Entities
    {
        $sql = 'SELECT user_id, role
            from role
            where user_id = :user_id';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $user_id]);

        $entities = new Entities();
        while ($row = $stmt->fetch()) {
            $entities->addEntity(new Entity($row));
        }

        return $entities;
    }

    /**
     * Delete roles for a given user
     *
     * @param int $user_id
     * @throws Runtime
     */
    public function deleteByUserId(int $user_id): void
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

        /** @var Entity $role */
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
    public function update(int $userId, Entities $roles): Entities
    {
        /** @var Entity $role */
        foreach ($roles as $role) {
            if ($userId !== $role->getUserId()) {
                throw new Range('userId must be constant');
            }
        }

        $this->deleteByUserId($userId);
        return $this->save($roles);
    }

}
