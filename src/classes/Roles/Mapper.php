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
        $sql = "SELECT user_id, role
            from role
            where user_id = :user_id";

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

}
