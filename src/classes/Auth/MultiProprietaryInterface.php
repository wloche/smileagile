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

declare(strict_types=1);

namespace Auth;

use Ownership\Entities as Owners;

/**
 * Interface MultiProprietaryInterface
 * @package Auth
 */
interface MultiProprietaryInterface
{
    /**
     * @return Owners|null Null: not loaded
     */
    public function getOwners(): ?Owners;

    /**
     * Is the given user a legit (potential) owner?
     *
     * @param int $user_id User Id
     * @return bool
     */
    public function isOwner($user_id): bool;
}
