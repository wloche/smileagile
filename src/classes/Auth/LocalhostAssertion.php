<?php
/**
 * Basic check `$_SERVER['SERVER_NAME'] === 'localhost'`
 *
 * @see https://github.com/laminas/laminas-permissions-acl for the canonical source repository
 * @package Auth
 */

namespace Auth;

use Laminas\Permissions\Acl\Assertion\AssertionInterface;
use Laminas\Permissions\Acl\Acl;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Laminas\Permissions\Acl\Role\RoleInterface;

/**
 * Basic check `$_SERVER['SERVER_NAME'] === 'localhost'`
 *
 * @package Auth
 */
class LocalhostAssertion implements AssertionInterface
{

    /**
     * @inheritDoc
     */
    public function assert(Acl $acl, RoleInterface $role = null, ResourceInterface $resource = null, $privilege = null)
    {
        trigger_error(__METHOD__ . "(): {$_SERVER['SERVER_NAME']}, $privilege", E_USER_NOTICE);
        return $_SERVER['SERVER_NAME'] === 'localhost';
    }
}
