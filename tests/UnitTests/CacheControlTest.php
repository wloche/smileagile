<?php
/**
 * Class CacheControlTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Auth\CacheControl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class CacheControlTest
 *
 * `max-age` is a directive of `Cache-Control`, not an HTTP header
 *
 * @package Tests\UnitTests
 */
class CacheControlTest extends UnitTest
{

    /**
     * @return array
     */
    public static function publicProvider(): array
    {
        return [
            'one day'  => [86400, 'public, max-age=86400'],
            'zero'     => [0, 'public, max-age=0'],
            'negative' => [-5, 'public, max-age=0'],
        ];
    }

    #[Test]
    #[DataProvider('publicProvider')]
    public function publicHeader(int $maxAge, string $expected): void
    {
        $this->assertSame($expected, CacheControl::public($maxAge));
    }

    #[Test]
    public function privateNoStore(): void
    {
        $this->assertSame('private, no-store', CacheControl::PRIVATE_NO_STORE);
    }
}
