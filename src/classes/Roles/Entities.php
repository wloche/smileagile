<?php
/**
 * Class Entities
 *
 * @package Roles
 */

declare(strict_types=1);

namespace Roles;

/**
 * Class Entities
 *
 * @package Roles
 */
class Entities extends \Core\Entities
{

    /**
     * Does this collection has the given role?
     *
     * @param string $role One of {@see \Auth\Acl::ROLES}
     *
     * @return bool
     */
    public function has(string $role): bool
    {
        /** @var Entity $entity */
        foreach ($this as $entity) {
            if ($entity->is($role)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Get the roles the current user has
     *
     * @return string[] f.e. [\Auth\Acl::ROLE_USERS_ADMIN, \Auth\Acl::ROLE_TEAMS_ADMIN, \Auth\Acl::ROLE_TEAMS_OWNER]
     */
    public function getRoles(): array
    {
        $roles = [];
        /** @var Entity $entity */
        foreach ($this as $entity) {
            $roles[] = $entity->getRole();
        }
        return $roles;
    }

}
