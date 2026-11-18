<?php
/**
 * Class LocalhostAssertionTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Auth\Acl;
use Auth\LocalhostAssertion;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class LocalhostAssertionTest
 *
 * "Local" is the network peer (REMOTE_ADDR), not the Host header (SERVER_NAME) that the sender chooses
 *
 * @package Tests\UnitTests
 */
class LocalhostAssertionTest extends UnitTest
{
    /** @var array<string, mixed> $_SERVER before the test */
    private array $server = [];

    #[Before]
    public function saveServer(): void
    {
        $this->server = $_SERVER;

        // The assertion traces each check with an E_USER_NOTICE (the audit line of the logs)
        set_error_handler(static fn (int $errno): bool => $errno === E_USER_NOTICE, E_USER_NOTICE);
    }

    #[After]
    public function restoreServer(): void
    {
        restore_error_handler();
        $_SERVER = $this->server;
    }

    /**
     * @return array [REMOTE_ADDR, is local]
     */
    public static function peerProvider(): array
    {
        return [
            'loopback IPv4'          => ['127.0.0.1', true],
            'loopback IPv6'          => ['::1', true],
            'loopback IPv4-mapped'   => ['::ffff:127.0.0.1', true],
            'Docker gateway'         => ['172.18.0.1', false],
            'private network'        => ['10.0.0.5', false],
            'public address'         => ['203.0.113.7', false],
            'CloudFront-like peer'   => ['130.176.0.10', false],
            'empty'                  => ['', false],
        ];
    }

    #[Test]
    #[DataProvider('peerProvider')]
    public function theNetworkPeerDecides(string $peer, bool $expected): void
    {
        $_SERVER['REMOTE_ADDR'] = $peer;
        $_SERVER['SERVER_NAME'] = 'www.smileagile.io';

        $this->assertSame($expected, (new LocalhostAssertion())->assert(new Acl()));
    }

    #[Test]
    public function theHostNameDoesNotMakeItLocal(): void
    {
        // Apache builds SERVER_NAME from the Host header of the request
        $_SERVER['REMOTE_ADDR'] = '203.0.113.7';
        $_SERVER['SERVER_NAME'] = 'localhost';

        $this->assertFalse((new LocalhostAssertion())->assert(new Acl()));
    }

    #[Test]
    public function noPeerIsNotLocal(): void
    {
        unset($_SERVER['REMOTE_ADDR']);
        $_SERVER['SERVER_NAME'] = 'localhost';

        $this->assertFalse((new LocalhostAssertion())->assert(new Acl()));
    }

    /**
     * @return array
     */
    public static function localResourceProvider(): array
    {
        return [
            'settings'    => [Acl::RESOURCE_SETTINGS],
            'users'       => [Acl::RESOURCE_USERS],
            'null (backdoor)' => [Acl::RESOURCE_NULL],
        ];
    }

    #[Test]
    #[DataProvider('localResourceProvider')]
    public function guestLocalPrivilegeIsAllowedFromTheLoopbackOnly(string $resource): void
    {
        $acl = new Acl();

        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $this->assertTrue($acl->isAllowed(Acl::ROLE_GUEST, $resource, Acl::PRIVILEGE_GUEST_LOCAL));

        $_SERVER['REMOTE_ADDR'] = '203.0.113.7';
        $_SERVER['SERVER_NAME'] = 'localhost';
        $this->assertFalse($acl->isAllowed(Acl::ROLE_GUEST, $resource, Acl::PRIVILEGE_GUEST_LOCAL));
    }
}
