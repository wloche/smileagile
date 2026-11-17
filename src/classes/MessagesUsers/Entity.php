<?php
/**
 * Class Entity
 *
 * @package MessagesUsers
 */

declare(strict_types=1);

namespace MessagesUsers;

use Core\DatabaseEntity;
use Core\Exception\Runtime;

/**
 * Class Entity
 *
 * @package MessagesUsers
 */
class Entity extends DatabaseEntity
{
    protected ?int $message_id = null;
    /** Its recipient */
    protected ?int $user_id = null;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty
     * @throws Runtime If a mandatory attribute is missing
     */
    public function __construct(array $data, bool $empty = false)
    {
        if ($empty) {
            //--- For Resource check usage, on creation
            return;
        }

        if (!array_key_exists('message_id', $data)) {
            throw new Runtime('message_id attribute is mandatory');
        }
        if (!array_key_exists('user_id', $data)) {
            throw new Runtime('user_id subject is mandatory');
        }

        $this
            ->setMessageId((int) $data['message_id'])
            ->setUserId((int) $data['user_id']);
    }

    /**
     * Set message_id
     */
    public function setMessageId(int $message_id): self
    {
        $this->message_id = $message_id;
        return $this;
    }

    /** @inheritDoc
     * @throws Runtime
     */
    public function getId(): ?int
    {
        throw new Runtime(__METHOD__ . "(): Not valid");
    }

    /**
     * Get message_id
     */
    public function getMessageId(): int
    {
        return $this->message_id;
    }

    /**
     * Set user_id
     */
    public function setUserId(int $user_id): self
    {
        $this->user_id = $user_id;
        return $this;
    }
    /**
     * Get user_id
     */
    public function getUserId(): int
    {
        return $this->user_id;
    }

    /**
     * @inheritDoc
     */
    protected function _toArray($includeKey = true, array $cols = []): array
    {
        return
            [
                'message_id' => $this->getMessageId(),
                'user_id'    => $this->getUserId()
            ];
    }

    /**
     * @inheritDoc
     */
    public function fromArray(array $values): self
    {
        $newEntity = clone $this;

        $newEntity
            ->setMessageId((int) ($values['message_id'] ?? 0))
            ->setUserId((int) ($values['user_id'] ?? 0));

        return $newEntity;
    }

}
