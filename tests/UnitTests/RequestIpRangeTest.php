<?php
/**
 * Class RequestIpRangeTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Request;
use OAuth\Controller;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class RequestIpRangeTest
 *
 * {@see Request::ipInRange()}, {@see Request::ipv4Range()}: Anthropic's range, its bounds included; IPv6 and invalid
 * addresses never in it
 *
 * @package Tests\UnitTests
 */
class RequestIpRangeTest extends UnitTest
{

    /**
     * @return array [IP, in Anthropic's range]
     */
    public static function ipProvider(): array
    {
        return [
            'the first address'  => ['160.79.104.0', true],
            'inside'             => ['160.79.107.42', true],
            'the last address'   => ['160.79.111.255', true],
            'just before'        => ['160.79.103.255', false],
            'just after'         => ['160.79.112.0', false],
            'elsewhere'          => ['192.0.2.10', false],
            'IPv6'               => ['2001:db8::1', false],
            'not an address'     => ['160.79.104', false],
            'none'               => [null, false],
        ];
    }

    /**
     * @param string|null $ip
     * @param bool $expected
     */
    #[Test]
    #[DataProvider('ipProvider')]
    public function ipInRange(?string $ip, bool $expected): void
    {
        $this->assertSame($expected, Request::ipInRange($ip, Controller::ANTHROPIC_RANGE));
    }

    /**
     * The bounds, as integers (MySQL's INET_ATON())
     */
    #[Test]
    public function ipv4Range(): void
    {
        $this->assertSame([ip2long('160.79.104.0'), ip2long('160.79.111.255')], Request::ipv4Range('160.79.104.0/21'));
        $this->assertSame([ip2long('192.0.2.10'), ip2long('192.0.2.10')], Request::ipv4Range('192.0.2.10/32'));
        $this->assertSame([ip2long('192.0.2.0'), ip2long('192.0.2.255')], Request::ipv4Range('192.0.2.77/24'));
    }

}
