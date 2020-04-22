<?php
/**
 * Class Entity
 *
 * @package Roles
 */

namespace Roles;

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
    /** @var int user_id */
    protected $user_id;
    /** @var string Role, one of @see ROLES */
    protected $role;
    /** @var array Valid roles */
    private const ROLES = [
        'GUEST',
        'USERS.ADMIN',
        'TEAMS.ADMIN', 'TEAMS.OWNER',
        'ORGANIZATIONS.ADMIN', 'ORGANIZATIONS.OWNER'
    ];

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     *
     * @throws Range
     * @throws Runtime If a mandatory attribute is missing
     */
    public function __construct(array $data)
    {
        if (!array_key_exists('user_id', $data)) {
            throw new Runtime('user_id attribute is mandatory');
        }
        if (!array_key_exists('role', $data)) {
            throw new Runtime('role attribute is mandatory');
        }

        $this->setUserId($data['user_id']);
        $this->setRole($data['role']);
    }

    /**
     * Is the current role same as the given one
     *
     * @param string $role
     *
     * @return bool
     */
    public function is($role): bool
    {
        return $role === $this->getRole();
    }

    /**
     * Set primary key (user_id)
     * @param int $id
     */
    public function setId($id): void
    {
        $this->setUserId($id);
    }

    /**
     * Set user_id (the primary key)
     * @param int $user_id
     */
    public function setUserId($user_id): void
    {
        $this->user_id = (int) $user_id;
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
     * Set role
     *
     * @param string $role Role
     *
     * @return void
     *
     * @throws Range If not in @see ROLES
     */
    public function setRole($role): void
    {
        if (!in_array($role, self::ROLES)) {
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
    public function getOwnerId()
    {
        return $this->getUserId();
    }

    /**
     * @inheritDoc
     */
    public function getRoleId()
    {
        return $this->getRole();
    }

}
