<?php
/**
 * Is the request from the machine itself? Checks the network peer (`$_SERVER['REMOTE_ADDR']`) is the loopback address.
 *
 * Not `$_SERVER['SERVER_NAME']`: Apache builds it from the `Host` header, which the sender chooses.
 * Behind CloudFront the peer is a CloudFront address, never the loopback one.
 *
 * @see https://github.com/laminas/laminas-permissions-acl for the canonical source repository
 * @package Auth
 */

declare(strict_types=1);

namespace Auth;

use Laminas\Permissions\Acl\Assertion\AssertionInterface;
use Laminas\Permissions\Acl\Acl;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Laminas\Permissions\Acl\Role\RoleInterface;

/**
 * Is the request from the machine itself?
 *
 * @package Auth
 */
class LocalhostAssertion implements AssertionInterface
{
    /** @var string[] Peers considered local */
    private const array LOOPBACK_ADDRESSES = ['127.0.0.1', '::1', '::ffff:127.0.0.1'];

    /**
     * @inheritDoc
     */
    public function assert(Acl $acl, ?RoleInterface $role = null, ?ResourceInterface $resource = null, $privilege = null)
    {
        $peer = $_SERVER['REMOTE_ADDR'] ?? '';
        trigger_error(__METHOD__ . "(): $peer, $privilege", E_USER_NOTICE);

        return self::isLoopback($peer);
    }

    /**
     * Is the network peer the loopback address?
     *
     * @param string|null $peer `REMOTE_ADDR`
     *
     * @return bool
     */
    public static function isLoopback(?string $peer): bool
    {
        return in_array($peer, self::LOOPBACK_ADDRESSES, true);
    }
}
