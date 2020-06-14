<?php
/**
 * Applicable to Resources and Roles.
 *
 * Provides information about the owners of some object. Used in conjunction
 * with the {@see MultiOwnershipAssertion} assertion.
 *
 * Based on Laminas\Permissions\Acl\ProprietaryInterface
 * @see https://github.com/laminas/laminas-permissions-acl for the canonical source repository
 * @package Auth
 */

namespace Auth;

use Ownership\Entities as Owners;

/**
 * Interface MultiProprietaryInterface
 * @package Auth
 */
interface MultiProprietaryInterface
{
    /**
     * @return Owners
     */
    public function getOwners();
}
