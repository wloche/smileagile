<?php
/**
 * Based on Laminas\Permissions\Acl\Assertion\OwnershipAssertion
 *
 * @see https://github.com/laminas/laminas-permissions-acl for the canonical source repository
 * @package Auth
 */

declare(strict_types=1);

namespace Auth;

use Laminas\Permissions\Acl\Assertion\AssertionInterface;
use Laminas\Permissions\Acl\ProprietaryInterface;

use Laminas\Permissions\Acl\Acl;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Laminas\Permissions\Acl\Role\RoleInterface;

/**
 * Makes sure that some Resource is owned by certain Role and on of the owners
 *
 * Its owners get every privilege; a teammate it's shared with (a potential owner: the same email domain as an owner
 * who shares their teams, {@see \Teams\Entity::isOwner()}) reads it and adds it to their list, nothing else
 *
 * @package Auth
 */
class MultiOwnershipAssertion implements AssertionInterface
{

    /** A potential owner's privileges: the reads, and their own ownership ({@see \Ownership\ApiController::create()}) */
    public const array POTENTIAL_OWNER_PRIVILEGES = [
        'teams.canReadOwn', 'teams.surveys.canViewOwn', 'teams.ownership.canReadOwn', 'teams.ownership.canCreateOwn',
    ];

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
        }

        //--- A potential owner: the reads and joining only, never a change
        return in_array($privilege, self::POTENTIAL_OWNER_PRIVILEGES, true) && $resource->isOwner($loggedUserId);
    }
}
