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

    /** @var string Claim separator */
    private const CLAIM_SEPARATOR = '|';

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
     * Claim to put in the JWT
     *
     * @return string f.e. |USERS.ADMIN|TEAMS.ADMIN|TEAMS.OWNER|
     */
    public function getClaim()
    {
        $claim = [];
        foreach ($this as $entity) {
            /** @var $entity Entity */
            $claim[] = $entity->getRole();
        }
        return self::CLAIM_SEPARATOR
            . implode(self::CLAIM_SEPARATOR, $claim)
            . self::CLAIM_SEPARATOR;
    }

}
