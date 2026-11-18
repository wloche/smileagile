<?php
/**
 * Class NullEntity
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

use Auth\Acl;
use Core\Exception\Range;
use Laminas\Permissions\Acl\ProprietaryInterface;
use Laminas\Permissions\Acl\Resource\ResourceInterface;

/**
 * Class NullEntity: no resource (the ACL's null resource), f.e. no team, no user to load
 *
 * @package Core
 */
class NullEntity extends DatabaseEntity implements ResourceInterface, ProprietaryInterface
{

    /** user_id: none */
    protected int $user_id = -1;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array<mixed> $data None: a null entity has no attributes
     * @param bool $empty Its data not checked
     * @throws Range
     */
    public function __construct(array $data, bool $empty = false)
    {
        if ($empty) {
            return;
        }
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
