<?php
/**
 * Class Entity
 *
 * @package MessagesUsers
 */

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
    /** @var int message_id */
    protected $message_id;
    /** @var int user_id */
    protected $user_id;

    /** @var string created_on */
    protected $created_on;
    /** @var string sent_on */
    protected $sent_on;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty
     * @throws Runtime If a mandatory attribute is missing
     */
    public function __construct(array $data, $empty = false)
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
            ->setMessageId($data['message_id'])
            ->setUserId($data['user_id']);
    }

    /**
     * Set message_id
     * @param int $message_id
     * @return self
     */
    public function setMessageId($message_id): self
    {
        $this->message_id = (int) $message_id;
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
     * @return int
     */
    public function getMessageId(): int
    {
        return $this->message_id;
    }

    /**
     * Set user_id
     * @param int $user_id
     * @return self
     */
    public function setUserId($user_id): self
    {
        $this->user_id = $user_id;
        return $this;
    }
    /**
     * Get user_id
     * @return string
     */
    public function getUserId(): int
    {
        return $this->user_id;
    }

    /**
     * Get created_on
     * @return string
     */
    public function getCreatedOn(): string
    {
        return $this->created_on;
    }

    /**
     * Get sent_on
     * @return string
     */
    public function getSentOn(): string
    {
        return $this->sent_on;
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
    public function fromArray(array $values): \Core\Entity
    {
        $newEntity = clone $this;

        $newEntity
            ->setMessageId($values['message_id'])
            ->setUserId($values['user_id']);

        return $newEntity;
    }

}
