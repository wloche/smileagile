<?php
/**
 * Class Mapper
 *
 * @package Users
 */

namespace Users;

use Core\Exception\NotFound;
use Core\Exception\Range;

/**
 * Class Mapper
 *
 * @package Users
 */
class Mapper extends \Core\Mapper
{

    /**
     * Get one user by its ID
     *
     * @param int $user_id
     *
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     */
    public function getById($user_id): Entity
    {
        if (!filter_var($user_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new Range('"team_id" must be an INT');
        }

        $sql = 'SELECT *
            from user
            where user_id = :user_id';
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['user_id' => (int) $user_id]);

        if ($result) {
            $res = $stmt->fetch();
            if ($res !== false) {
                return new Entity($res);
            }
        }

        throw new NotFound("User id='$user_id' does not exist");
    }
    /**
     * Get a user of a given email
     *
     * @param string $email Email
     *
     * @return Entity
     *
     * @throws NotFound
     */
    public function getByEmail($email): Entity
    {
        $sql = 'SELECT *
            from user
            where email = :email';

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
