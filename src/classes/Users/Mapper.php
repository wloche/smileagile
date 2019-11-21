<?php
/**
 * Class Mapper
 *
 * @package Users
 */

namespace Users;

use Core\Exception\Conflict;
use Core\Exception\Runtime;
use Core\Exception\NotFound;

/**
 * Class Mapper
 *
 * @package Users
 */
class Mapper extends \Core\Mapper
{

    /**
     * Get a user of a given email
     *
     * @param string $email Email
     *
     * @return Entity
     *
     * @throws NotFound
     */
    public function getByEmail($email)
    {
        $sql = "SELECT *
            from user
            where email = :email";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['email' => $email]);
        if ($result) {
            $row = $stmt->fetch();
            if ($row !== false) {
                return new Entity($row);
            }
        }

        throw new NotFound('Either the email and/or the password is wrong');
    }

}
