<?php
/**
 * Class NextSurveyNameTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Teams\ViewsController;
use Tests\Core\UnitTest;

/**
 * Class NextSurveyNameTest
 *
 * {@see ViewsController::nextSurveyName()}: Start a survey's modal, its name prefilled from the team's pattern and its
 * last survey; none without a pattern or with an unknown token
 *
 * @package Tests\UnitTests
 */
class NextSurveyNameTest extends UnitTest
{

    /**
     * @return array [pattern, the last survey's name or null, expected]
     */
    public static function namesProvider(): array
    {
        return [
            'The next sprint'      => ['%%TEAM%% Sprint %%LAST+1%%', 'Phoenix Sprint 28', 'Phoenix Sprint 29'],
            'Two by two'           => ['%%TEAM%% Sprint %%LAST+2%%', 'Phoenix Sprint 28', 'Phoenix Sprint 30'],
            'The first survey'     => ['%%TEAM%% Sprint %%LAST+1%%', null, 'Phoenix Sprint 1'],
            'The year'             => ['Sprint %%YEAR%% %%TEAM%%', null, 'Sprint ' . date('o') . ' Phoenix'],
            'No token'             => ['Retro', null, 'Retro'],
            'No pattern'           => ['', 'Phoenix Sprint 28', ''],
            'Only spaces'          => ['   ', null, ''],
            'An unknown token'     => ['%%TEAM%% %%MONTH%%', null, ''],
        ];
    }

    /**
     * @param string $pattern
     * @param string|null $last
     * @param string $expected
     */
    #[Test]
    #[DataProvider('namesProvider')]
    public function nextSurveyName(string $pattern, ?string $last, string $expected): void
    {
        $team = (new \Teams\Entity(['team_id' => 7, 'name' => 'Phoenix']))->setSurveyPattern($pattern);

        $this->assertSame($expected, ViewsController::nextSurveyName($team, $last === null ? null : ['name' => $last]));
    }

}
