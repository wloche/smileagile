<?php
/**
 * Class Entities
 *
 * @package Roles
 */

namespace Roles;

use Core\Exception\NotImplemented;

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
     * @param $role
     *
     * @return bool
     */
    public function has($role): bool
    {
        foreach ($this as $entity) {
            /** @var $entity Entity */
            if ($entity->is($role)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Get the roles the current user has
     *
     * @return array f.e. [\Auth\Acl::ROLE_USERS_ADMIN', \Auth\Acl::ROLE_TEAMS_ADMIN', \Auth\Acl::ROLE_TEAMS_OWNER]
     */
    public function getRoles(): array
    {
        $roles = [];
        foreach ($this as $entity) {
            /** @var $entity Entity */
            $roles[] = $entity->getRole();
        }
        return $roles;
    }

}
