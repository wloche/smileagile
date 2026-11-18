<?php
/**
 * Class VersionsTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Version;
use Core\Versions;
use Core\Exception\Runtime;
use Tests\Core\UnitTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class VersionsTest
 *
 * @package Tests\UnitTests
 */
class VersionsTest extends UnitTest
{

    /**
     * Versions comparison
     *
     * @return array
     */
    public static function versionsCompareProvider(): array
    {
        return [
            ['1.2.3', [1, 2, 3], 0],
            [[1, 2, 3], [1, 2, 3], 0],
            ['1.2', [1, 2, 1], -1],
            ['1', [1, 0, 0], 0],
            ['0', [0, 0, 1], -1],
            ['432423', [432422, 0, 0], 1],
            [['10', '20', '30'], [10, 20, 30], 0],
            [['10', '20', '31'], [10, 20, 30], 1],
            [['10', '20', '29'], [10, 20, 30], -1],
            [['10', '21', '30'], [10, 20, 30], 1],
            [['10', '19', '30'], [10, 20, 30], -1],
            [[11, '20', '30'], [10, 20, 30], 1],
            [[9, 20, '30'], [10, 20, 30], -1],
            [[1, 20, '30'], [10, 20, 30], -1],
            [[45, 0, 0], [10, 20, 30], 1],
        ];
    }

    /**
     * Compare versions
     *
     * @param string|array $v1  Version
     * @param string|array $v2  Version
     * @param int          $res Expected result
     *
     * @throws Runtime
     */
    #[Test]
    #[DataProvider('versionsCompareProvider')]
    public function compareVersion(string|array $v1, string|array $v2, int $res): void
    {
        $r = Versions::compare(new Version($v1), new Version($v2));

        $this->assertEquals($res, $r);
    }

    /**
     * Next versions
     *
     * @return array
     */
    public static function versionsNextProvider(): array
    {
        return [
            ['1.2.3', '1.2.3', '1.2.4'],
            ['1.2.3', null, '1.2.4'],
            ['1.4.4', '1.2.3', '1.4.5'],
            ['2.4.4', '2.2.3', '2.4.5'],
            ['1.2.3', '1.4.2', '1.4.3'],
            ['2.2.3', '2.4.2', '2.4.3'],
            ['10.0.0', null, '10.0.1'],
            ['10.0.0', '10.0.0', '10.0.1'],
            ['10.0.0', '10.0.1', '10.0.2'],
            ['10.0.1', '10.0.0', '10.0.2'],
            ['0.0.0', '0.0.0', '0.0.1'],
            ['0.0.0', '0.0.28', '0.0.29'],
            ['0.0.28', '0.0.0', '0.0.29'],
        ];
    }

    /**
     * Next versions
     *
     * @param string|array $v1 Version 1
     * @param string|array|null $v2 Version 2: none, the next of $v1
     * @param string|array $vn Expected next version
     *
     * @throws Runtime
     */
    #[Test]
    #[DataProvider('versionsNextProvider')]
    public function validVersionFromString(string|array $v1, string|array|null $v2, string|array $vn): void
    {
        $v = Versions::next(new Version($v1), $v2 ? new Version($v2) : null);
        $this->assertEquals($vn, $v);
    }

}
