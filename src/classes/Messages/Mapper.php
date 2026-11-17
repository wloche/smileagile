<?php
/**
 * Class Mapper
 *
 * @package Messages
 */

declare(strict_types=1);

namespace Messages;

use Core\Exception\NotFound;
use Core\Exception\Runtime;
use \Core\Exception\Range;

/**
 * Class Mapper
 *
 * @package Messages
 */
class Mapper extends \Core\Mapper
{

    /**
     * Get a message by its ID
     *
     * @param int $id message_id
     * @return Entity
     *
     * @throws Range
     * @throws Runtime
     * @throws NotFound
     */
    public function getById(int $id): Entity
    {
        if ($id <= 0) {
            throw new Range('"message_id" must be an INT > 0');
        }

        $sql = 'SELECT message_id, roles, subject, body, owner_id
            from message
            where message_id = :message_id';
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['message_id' => $id]);

        if ($result) {
            $res = $stmt->fetch();
            if ($res !== false) {
                return new Entity($res);
            }
        }

        throw new NotFound("Message #$id does not exist");
    }

    /**
     * Get ALL messages
     *
     * @return Entities
     *
     * @throws Runtime
     * @throws Range
     */
    public function getAll(): Entities
    {
        $sql = 'SELECT message_id, roles, subject, body, owner_id
            from message
            order by message_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute();

        $entities = new Entities();
        if ($result !== false) {
            while ($row = $stmt->fetch()) {
                $entities->addEntity(new Entity($row));
            }
        }

        return $entities;
    }

    /**
     * Delete a message
     *
     * @param Entity $message
     * @throws Runtime
     */
    public function delete(Entity $message): void
    {
        $sql = 'DELETE from message
            where message_id = :message_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['message_id'=> $message->getMessageId()]);

        if (!$result) {
            throw new Runtime("Cannot delete Message #{$message->toJson()}");
        }
    }

    /**
     * Save a message
     *
     * @param Entity $message
     * @return Entity
     * @throws Runtime
     */
    public function save(Entity $message): Entity
    {
        $entity = clone $message;

        $sql = 'insert into message
            (roles, subject, body, owner_id) values
            (:roles, :subject, :body, :owner_id)';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($entity->toArray(false));

        if (!$result) {
            throw new Runtime('Could not save record');
        }

        $entity->setId((int) $this->db->lastInsertId());
        return $entity;
    }

    /**
     * Update a message
     *
     * @param Entity $message
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function update(Entity $message): Entity
    {
        $sql = 'update message
            set roles   = :roles,
                subject = :subject,
                body    = :body,
                updated_on = now()
            where message_id = :message_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(
            $message->toArray(
                true,
                [ 'roles', 'subject', 'body', 'message_id' ]
            )
        );

        if (!$result) {
            trigger_error(__METHOD__ . "({$message->getId()}): " . implode(' ', $stmt->errorInfo()), E_USER_WARNING);
            throw new Runtime("Could not update the message");
        }

        return $this->getById((int) $message->getId());
    }

}
