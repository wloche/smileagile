<?php
/**
 * Class Entity
 *
 * @package Messages
 */

namespace Messages;

use Auth\Acl;
use Core\DatabaseEntity;
use Core\Exception\Runtime;
use Laminas\Permissions\Acl\ProprietaryInterface;
use Laminas\Permissions\Acl\Resource\ResourceInterface;

/**
 * Class Entity
 *
 * @package Messages
 */
class Entity extends DatabaseEntity implements ResourceInterface, ProprietaryInterface
{
    /** @var int message_id */
    protected $message_id;

    /** @var string roles */
    protected $roles;
    /** @var string subject */
    protected $subject;
    /** @var string body */
    protected $body;

    /** @var int owner_id */
    protected $owner_id;

    /** @var string created_on */
    protected $created_on;
    /** @var string updated_on */
    protected $updated_on;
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
        if (!array_key_exists('subject', $data)) {
            throw new Runtime('domain subject is mandatory');
        }
        if (!array_key_exists('body', $data)) {
            throw new Runtime('key body is mandatory');
        }

        $this->setMessageId($data['message_id'] ?? 0);
        $this->setRoles($data['roles'] ?? '');
        $this->setSubject($data['subject']);
        $this->setBody($data['body']);
        $this->setOwnerId($data['owner_id']);
    }

    /**
     * Set primary key (message_id)
     * @param int $id
     */
    public function setId($id): void
    {
        $this->setMessageId($id);
    }

    /**
     * Set message_id (the primary key)
     * @param int $message_id
     */
    public function setMessageId($message_id): void
    {
        $this->message_id = (int) $message_id;
    }

    /** @inheritDoc */
    public function getId(): ?int
    {
        return $this->getMessageId();
    }

    /**
     * Get message_id
     * @return int
     */
    public function getMessageId(): ?int
    {
        return $this->message_id;
    }

    /**
     * Set roles
     * @param string $roles
     * @return Entity
     */
    public function setRoles($roles): self
    {
        $this->roles = $roles;
        return $this;
    }
    /**
     * Get roles
     * @return string
     */
    public function getRoles(): string
    {
        return $this->roles;
    }

    /**
     * Set subject
     * @param string $subject
     * @return Entity
     */
    public function setSubject($subject): self
    {
        $this->subject = $subject;
        return $this;
    }
    /**
     * Get subject
     * @return string
     */
    public function getSubject(): string
    {
        return $this->subject;
    }

    /**
     * Set body
     * @param string $body
     * @return Entity
     */
    public function setBody($body): self
    {
        $this->body = $body;
        return $this;
    }
    /**
     * Get body
     * @return string
     */
    public function getBody(): string
    {
        return $this->body;
    }

    /**
     * Set owner_id
     * @param int $owner_id
     * @return Entity
     */
    public function setOwnerId($owner_id): self
    {
        $this->owner_id = $owner_id;
        return $this;
    }
    /**
     * Get owner_id
     * @return string
     */
    public function getOwnerId(): ?string
    {
        return $this->owner_id;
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
     * Get updated_on
     * @return string
     */
    public function getUpdatedOn(): string
    {
        return $this->updated_on;
    }

    /**
     * Set sent_on
     * @return string
     */
    public function setSentOn($sent_on): self
    {
        $this->sent_on = $sent_on;
        return $this;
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
            array_merge(
                $includeKey ? ['message_id' => $this->getMessageId()] : [],
                [
                    'roles'    => $this->getRoles(),
                    'subject'  => $this->getSubject(),
                    'body'     => $this->getBody(),
                    'owner_id' => $this->getOwnerId()
                ]
            );
    }

    /**
     * @inheritDoc
     */
    public function fromArray(array $values): \Core\Entity
    {
        $newEntity = clone $this;

        if (array_key_exists('message_id', $values)) {
            $newEntity->setMessageId($values['message_id']);
        }

        $newEntity
            ->setRoles($values['roles'] ?? '')
            ->setSubject($values['subject'])
            ->setBody($values['body'])
            ->setOwnerId($values['owner_id'] ?? null);

        return $newEntity;
    }

    /**
     * @inheritDoc
     */
    public function getResourceId()
    {
        return Acl::RESOURCE_MESSAGES;
    }

}
