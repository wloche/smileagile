<?php
/**
 * Based on Laminas\Permissions\Acl\Assertion\OwnershipAssertion
 *
 * @see https://github.com/laminas/laminas-permissions-acl for the canonical source repository
 * @package Auth
 */

declare(strict_types=1);

namespace Auth;

use Core\Mapper;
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
    public function assert(Acl $acl, ?RoleInterface $role = null, ?ResourceInterface $resource = null, $privilege = null)
    {
        //Assert passes if role or resource is not proprietary
        if (!$role instanceof ProprietaryInterface || !$resource instanceof MultiProprietaryInterface) {
            return true;
        }

        //Assert passes if resources does not have an owner
        if ($resource->getOwners() === null) {
            return true;
        }

        $app = \Core\App::getInstance();
        $loggedUserId = $app->getContainer()->get('loggedUserId');

        if (in_array(
            $role->getOwnerId(),
            $resource->getOwners()->getUserIds($resource->getResourceId())
        )) {
            return true;
        };

        return $resource->isOwner($loggedUserId);
    }
}
