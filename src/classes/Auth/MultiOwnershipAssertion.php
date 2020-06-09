<?php
/**
 * Based on Laminas\Permissions\Acl\Assertion\OwnershipAssertion
 *
 * @see https://github.com/laminas/laminas-permissions-acl for the canonical source repository
 * @package Auth
 */

namespace Auth;

use Laminas\Permissions\Acl\Assertion\AssertionInterface;
use Laminas\Permissions\Acl\ProprietaryInterface;

use Laminas\Permissions\Acl\Acl;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Laminas\Permissions\Acl\Role\RoleInterface;

/**
 * Makes sure that some Resource is owned by certain Role and on of the owners
 *
 * @package Auth
 */
class MultiOwnershipAssertion implements AssertionInterface
{

    /**
     * @inheritDoc
     */
    public function assert(Acl $acl, RoleInterface $role = null, ResourceInterface $resource = null, $privilege = null)
    {
        //Assert passes if role or resource is not proprietary
        if (!$role instanceof ProprietaryInterface || !$resource instanceof MultiProprietaryInterface) {
            return true;
        }

        var_dump($role->getOwnerId(), $resource->getOwners());
        //Assert passes if resources does not have an owner
//        if (/*$resource->getOwnerIds() === null ||*/ count($resource->getOwnerIds()) === 0) {
//            return true;
//        }

        return in_array(
            $role->getOwnerId(),
            $resource->getOwners()->getUserIds($resource->getResourceId())
        );
    }
}
