<?php
/**
 * Class Entity
 *
 * @package Roles
 */

declare(strict_types=1);

namespace Roles;

use Auth\Acl;

use Core\Exception\NotImplemented;
use Core\Exception\Range;
use Core\Exception\Runtime;

use Laminas\Permissions\Acl\ProprietaryInterface;
use Laminas\Permissions\Acl\Role\RoleInterface;


/**
 * Class Entity
 *
 * @package Roles
 */
class Entity extends \Core\DatabaseEntity implements RoleInterface, ProprietaryInterface
{
    /** Its user */
    protected int $user_id;
    /** One of {@see Acl::ROLES} */
    protected string $role;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty Refused: no empty one, its data are mandatory ({@see \Core\DatabaseEntity::factory()} refused)
     *
     * @throws Range The role unknown, or not a text
     * @throws Runtime If a mandatory attribute is missing
     */
    public function __construct(array $data, bool $empty = false)
    {
        if ($empty) {
            throw new \Core\Exception\Range(static::class . ': no empty one, its data are mandatory');
        }

        if (!array_key_exists('user_id', $data)) {
            throw new Runtime('user_id attribute is mandatory');
        }
        if (!array_key_exists('role', $data)) {
            throw new Runtime('role attribute is mandatory');
        }
        if (!is_string($data['role'])) {
            throw new Range('A role is a text');
        }

        $this->setUserId((int) $data['user_id']);
        $this->setRole($data['role']);
    }

    /**
     * Is the current role same as the given one
     *
     * @param string $role
     *
     * @return bool
     */
    public function is(string $role): bool
    {
        return $role === $this->getRole();
    }

    /**
     * Set primary key (user_id)
     */
    public function setId(int $id): void
    {
        $this->setUserId($id);
    }

    /**
     * Set user_id (the primary key)
     */
    public function setUserId(int $user_id): void
    {
        $this->user_id = $user_id;
    }

    /** @inheritDoc */
    public function getId(): int
    {
        return $this->getUserId();
    }

    /**
     * Get user_id
     */
    public function getUserId(): int
    {
        return $this->user_id;
    }

    /**
     * Set role
     *
     * @param string $role Role
     *
     * @return void
     *
     * @throws Range If not in @see ROLES
     */
    public function setRole(string $role): void
    {
        if (!in_array($role, Acl::ROLES, true)) {
            throw new Range("Unknown role '$role'");
        }
        $this->role = $role;
    }
    /**
     * Get role
     * @return string
     */
    public function getRole(): string
    {
        return $this->role;
    }

    /**
     * @inheritDoc
     * @throws NotImplemented
     */
    protected function _toArray($includeKey = true, array $cols = []): array
    {
        if (!$includeKey) {
            throw new NotImplemented(__CLASS__ . '::' . __METHOD__ . '() can only be used with keys');
        }

        return [
            'user_id' => $this->getUserId(),
            'role'    => $this->getRole()
        ];
    }

    /**
     * @inheritDoc
     */
    public function getOwnerId(): int
    {
        return $this->getUserId();
    }

    /**
     * @inheritDoc
     */
    public function getRoleId(): string
    {
        return $this->getRole();
    }

}
