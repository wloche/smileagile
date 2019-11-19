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
     * Get a user of a given email and password
     *
     * @param string $email
     * @param string $password
     *
     * @return Entity
     *
     * @throws NotFound
     */
    public function getBySurveyId($email, $password)
    {
        $sql = "SELECT *
            from user
            where email = :email and hash = :hash";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['email' => $email, 'hash' => hash('sha512', $password, false)]);

        if($result) {
            $row = $stmt->fetch();
            return new Entity($row);
        }

        throw new NotFound('Either the email and/or the password is wrong');
    }

}
