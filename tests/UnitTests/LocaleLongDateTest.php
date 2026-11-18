<?php
/**
 * Class LocaleLongDateTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class LocaleLongDateTest
 *
 * {@see Locale::longDate()}: a date in words, in English here (the untranslated texts); anything else unchanged.
 * The French order and month names: {@see \Tests\IntegrationTests\LegalPagesTest}.
 *
 * @package Tests\UnitTests
 */
class LocaleLongDateTest extends UnitTest
{

    /**
     * @return array [date, expected]
     */
    public static function dateProvider(): array
    {
        return [
            'a date'               => ['2026-10-05', 'October 5, 2026'],
            'first of the year'    => ['2027-01-01', 'January 1, 2027'],
            'not a date'           => ['soon', 'soon'],
            'an impossible date'   => ['2026-02-30', '2026-02-30'],
            'another format'       => ['05/10/2026', '05/10/2026'],
        ];
    }

    /**
     * @param string $date
     * @param string $expected
     */
    #[Test]
    #[DataProvider('dateProvider')]
    public function longDate(string $date, string $expected): void
    {
        $this->assertEquals($expected, Locale::longDate($date));
    }

}
