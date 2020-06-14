<?php
/**
 * Class NullEntity
 *
 * @package Core
 */

namespace Core;

use Auth\Acl;
use Core\Exception\Range;
use Laminas\Permissions\Acl\ProprietaryInterface;
use Laminas\Permissions\Acl\Resource\ResourceInterface;

/**
 * Class Entity
 *
 * @package Users
 */
class NullEntity extends DatabaseEntity implements ResourceInterface, ProprietaryInterface
{

    /** @var int user_id */
    protected $user_id = -1;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @throws Range
     */
    public function __construct(array $data)
    {
        if (count($data)) {
            throw new Range(__CLASS__ . ' should not have any attributes');
        }
    }

    /** @inheritDoc */
    public function getId(): int
    {
        return $this->getUserId();
    }
    /**
     * Get user_id
     * @return int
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
        return $includeKey ? ['user_id' => $this->getUserId()] : [];
    }

    /**
     * @inheritDoc
     */
    public function fromArray(array $values): Entity
    {
        return clone $this;
    }

    /**
     * @inheritDoc
     */
    public function getOwnerId()
    {
        return $this->getUserId();
    }

    /**
     * @inheritDoc
     */
    public function getResourceId()
    {
        return Acl::RESOURCE_NULL;
    }
}
