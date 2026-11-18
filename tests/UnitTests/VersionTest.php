<?php
/**
 * Class VersionTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Version;
use Core\Exception\Runtime;
use Tests\Core\UnitTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class VersionTest
 *
 * @package Tests\UnitTests
 */
class VersionTest extends UnitTest
{

    /**
     * Valid versions
     *
     * @return array
     */
    public static function validVersionsProvider(): array
    {
        return [
            ['1.2.3', [1, 2, 3]],
            ['v1.2.3', [1, 2, 3]],
            ['V1.2.3', [1, 2, 3]],
            ['V1.2', [1, 2, 0]],
            [[1, 2, 3], [1, 2, 3]],
            ['1.2', [1, 2, 0]],
            ['1', [1, 0, 0]],
            ['0', [0, 0, 0]],
            ['432423', [432423, 0, 0]],
            [['432', '43', '1'], [432, 43, 1]],
            [[0xff], [255, 0, 0]],
        ];
    }

    /**
     * Test valid versions
     *
     * @param string|array $tested   Tested Version
     * @param array $expected Expected Version
     *
     * @throws Runtime
     */
    #[Test]
    #[DataProvider('validVersionsProvider')]
    public function validVersionFromString(string|array $tested, array $expected): void
    {
        $version = new Version($tested);
        $this->assertEquals($expected, $version->toArray());
    }

    /**
     * Invalid versions
     *
     * @return array
     */
    public static function invalidVersionsProvider(): array
    {
        return [
            [[]],
            ['rewrwe'],
            ['qeqwq'],
            [['#']],
            [['1e']],
            [[0, 0, 0, 43]],
            [[0, 0, 0, -43]],
            [[0, -1, 0]],
        ];
    }

    /**
     * Test invalid versions
     *
     * @param string|array $tested Tested Version
     */
    #[Test]
    #[DataProvider('invalidVersionsProvider')]
    public function invalidVersionFromString(string|array $tested): void
    {
        try {
            $version = new Version($tested);
        } catch (\Exception $e) {
            $this->assertInstanceOf(Runtime::class, $e, 'Wrongly reported exception');
            return;
        }

        $this->fail('Expected a Runtime exception for "' . $version . '"');
    }

}
