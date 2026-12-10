<?php
/**
 * Class Entity
 *
 * @package Messages
 */

declare(strict_types=1);

namespace Messages;

use Auth\Acl;
use Core\DatabaseEntity;
use Core\Exception\Range;
use Core\Exception\Runtime;
use Laminas\Permissions\Acl\ProprietaryInterface;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use OpenApi\Spec as OAS;

/**
 * Class Entity
 *
 * @package Messages
 */
#[OAS\Schema(
    schema: 'Message',
    description: 'An email to the users, by role',
    required: ['roles', 'subject', 'body'],
    properties: [
        new OAS\Property(property: 'message_id', schema: new OAS\Schema(type: 'integer')),
        new OAS\Property(property: 'roles', schema: new OAS\Schema(type: 'string', description: 'Its recipients: roles, comma separated', example: 'TEAMS.OWNER')),
        new OAS\Property(property: 'subject', schema: new OAS\Schema(type: 'string')),
        new OAS\Property(property: 'body', schema: new OAS\Schema(type: 'string')),
        new OAS\Property(property: 'owner_id', schema: new OAS\Schema(type: ['integer', 'null'], description: 'The administrator who wrote it')),
    ],
)]
#[OAS\Schema(
    schema: 'MessageSent',
    required: ['emails'],
    properties: [new OAS\Property(property: 'emails', schema: new OAS\Schema(type: 'array', items: new OAS\Schema\Items(type: 'string'), description: 'Its recipients'))],
)]
class Entity extends DatabaseEntity implements ResourceInterface, ProprietaryInterface
{
    /** 0 until saved; null for an empty one (the ACL's check on creation) */
    protected ?int $message_id = null;

    /** Its recipients: roles, comma separated */
    protected string $roles = '';
    protected string $subject = '';
    protected string $body = '';

    /** The administrator who wrote it */
    protected ?int $owner_id = null;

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
        if (!array_key_exists('subject', $data)) {
            throw new Runtime('domain subject is mandatory');
        }
        if (!array_key_exists('body', $data)) {
            throw new Runtime('key body is mandatory');
        }

        $this->setMessageId((int) ($data['message_id'] ?? 0));
        $this->setRoles((string) ($data['roles'] ?? ''));
        $this->setSubject((string) $data['subject']);
        $this->setBody((string) $data['body']);
        $this->setOwnerId(isset($data['owner_id']) ? (int) $data['owner_id'] : null);
    }

    /**
     * Set primary key (message_id)
     */
    public function setId(int $id): void
    {
        $this->setMessageId($id);
    }

    /**
     * Set message_id (the primary key)
     */
    public function setMessageId(int $message_id): void
    {
        $this->message_id = $message_id;
    }

    /** @inheritDoc */
    public function getId(): ?int
    {
        return $this->getMessageId();
    }

    /**
     * Get message_id
     */
    public function getMessageId(): ?int
    {
        return $this->message_id;
    }

    /**
     * Set roles
     */
    public function setRoles(string $roles): self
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
     */
    public function setSubject(string $subject): self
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
     */
    public function setBody(string $body): self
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
     */
    public function setOwnerId(?int $owner_id): self
    {
        $this->owner_id = $owner_id;
        return $this;
    }
    /**
     * Get owner_id
     */
    public function getOwnerId(): ?int
    {
        return $this->owner_id;
    }

    /**
     * @inheritDoc
     */
    protected function fields($includeKey = true, array $cols = []): array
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
     * The message created or updated: its recipients' roles, its subject and body (mandatory, texts)
     *
     * @inheritDoc
     *
     * @throws Range A subject or a body missing, or not a text
     */
    public function fromArray(array $values): self
    {
        $newEntity = clone $this;

        if (array_key_exists('message_id', $values)) {
            $newEntity->setMessageId((int) $values['message_id']);
        }

        $newEntity
            ->setRoles(self::text($values, 'roles', false))
            ->setSubject(self::text($values, 'subject'))
            ->setBody(self::text($values, 'body'))
            ->setOwnerId(isset($values['owner_id']) ? (int) $values['owner_id'] : null);

        return $newEntity;
    }

    /**
     * A text of the request
     *
     * @param array $values
     * @param string $key
     * @param bool $mandatory
     * @return string
     *
     * @throws Range Missing (when mandatory), or not a text
     */
    private static function text(array $values, string $key, bool $mandatory = true): string
    {
        $value = $values[$key] ?? null;
        if ($value === null && !$mandatory) {
            return '';
        }
        if (!is_string($value) || ($mandatory && trim($value) === '')) {
            throw new Range("\"$key\" is mandatory, a text");
        }

        return $value;
    }

    /**
     * @inheritDoc
     */
    public function getResourceId(): string
    {
        return Acl::RESOURCE_MESSAGES;
    }

}
