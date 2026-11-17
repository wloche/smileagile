<?php
/**
 * Class Mapper
 *
 * @package MessagesUsers
 */

declare(strict_types=1);

namespace MessagesUsers;

use \Core\Exception\Forbidden;
use \Core\Exception\NotFound;
use \Core\Exception\Runtime;
use \Core\Exception\Range;

/**
 * Class Mapper
 *
 * @package MessagesUsers
 */
class Mapper extends \Core\Mapper
{

    /**
     * Save a message sent to a user
     *
     * @param Entity $entity
     * @return Entity
     *
     * @throws Runtime
     */
    public function save(Entity $entity): Entity
    {
        $sql = 'insert into message_user
            (message_id, user_id, created_on, sent_on) values
            (:message_id, :user_id, CURRENT_TIME, CURRENT_TIME)';

        $stmt = $this->db->prepare($sql);

        $result = $stmt->execute($entity->toArray(false, ['message_id', 'user_id']));

        if (!$result) {
            throw new Runtime('Could not save record');
        }

        return $entity;
    }

}
