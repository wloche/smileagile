<?php
/**
 * Class SurveyPatternTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Exception\Runtime;
use PHPUnit\Framework\Attributes\Test;
use Surveys\Entity as Survey;
use Surveys\SurveyPattern;
use Teams\Entity as Team;
use Tests\Core\UnitTest;

/**
 * Class SurveyPatternTest
 *
 * The name proposed for the next survey of a team
 *
 * @package Tests\UnitTests
 */
class SurveyPatternTest extends UnitTest
{

    /**
     * @param string $pattern
     * @return Team
     */
    private function team(string $pattern): Team
    {
        return new Team(['name' => 'Team8', 'survey_pattern' => $pattern]);
    }

    /**
     * @param string $name
     * @return Survey
     */
    private function survey(string $name): Survey
    {
        return new Survey(['name' => $name, 'team_id' => 1, 'is_anonymous' => true, 'is_closed' => true]);
    }

    #[Test]
    public function theFirstSurveyOfASequenceStartsAtOne(): void
    {
        $pattern = new SurveyPattern($this->team('Sprint %%YEAR%% WK%%LAST+1%% %%TEAM%%'));

        $this->assertSame('Sprint ' . date('o') . ' WK1 Team8', $pattern->getProcessed());
    }

    #[Test]
    public function theNextSurveyIsTheLastOnePlusOne(): void
    {
        $last = $this->survey('Sprint ' . date('o') . ' WK41 Team8');
        $pattern = new SurveyPattern($this->team('Sprint %%YEAR%% WK%%LAST+1%% %%TEAM%%'), $last);

        // Was a TypeError: str_replace() was given the int 42 (strict_types)
        $this->assertSame('Sprint ' . date('o') . ' WK42 Team8', $pattern->getProcessed());
    }

    #[Test]
    public function theIncrementIsTheOneOfThePattern(): void
    {
        $last = $this->survey('Sprint ' . date('o') . ' WK41 Team8');
        $pattern = new SurveyPattern($this->team('Sprint %%YEAR%% WK%%LAST+2%% %%TEAM%%'), $last);

        $this->assertSame('Sprint ' . date('o') . ' WK43 Team8', $pattern->getProcessed());
    }

    #[Test]
    public function aLastSurveyThatDoesNotMatchTheSequenceStartsIt(): void
    {
        $pattern = new SurveyPattern($this->team('Sprint %%LAST+1%%'), $this->survey('Retrospective'));

        $this->assertSame('Sprint 1', $pattern->getProcessed());
    }

    #[Test]
    public function theWeekAndTheTeamAreProcessed(): void
    {
        $pattern = new SurveyPattern($this->team('%%TEAM%% %%YEAR%% WK%%WEEK%%'));

        $this->assertSame('Team8 ' . date('o') . ' WK' . date('W'), $pattern->getProcessed());
    }

    #[Test]
    public function anUnknownPatternIsAnError(): void
    {
        $this->expectException(Runtime::class);

        (new SurveyPattern($this->team('Sprint %%UNKNOWN%%')))->getProcessed();
    }

    #[Test]
    public function theTextAroundThePlaceholderIsLiteral(): void
    {
        // '(', '+' and ')' of a team name are not a regular expression
        $team = new Team(['name' => 'Team (A+B)', 'survey_pattern' => 'Sprint %%LAST+1%% %%TEAM%%']);
        $pattern = new SurveyPattern($team, $this->survey('Sprint 41 Team (A+B)'));

        $this->assertSame('Sprint 42 Team (A+B)', $pattern->getProcessed());
    }

    #[Test]
    public function aDotIsNotAnyCharacter(): void
    {
        // 'Team.8' must not match 'TeamX8': the sequence starts again
        $team = new Team(['name' => 'Team.8', 'survey_pattern' => 'Sprint %%LAST+1%% %%TEAM%%']);
        $pattern = new SurveyPattern($team, $this->survey('Sprint 41 TeamX8'));

        $this->assertSame('Sprint 1 Team.8', $pattern->getProcessed());
    }

    #[Test]
    public function anUnbalancedParenthesisIsNotAnError(): void
    {
        // Was a warning: preg_match(): Compilation failed: missing closing parenthesis
        $team = new Team(['name' => 'Team (A', 'survey_pattern' => 'Sprint %%LAST+1%% %%TEAM%%']);
        $pattern = new SurveyPattern($team, $this->survey('Sprint 41 Team (A'));

        $this->assertSame('Sprint 42 Team (A', $pattern->getProcessed());
    }

    #[Test]
    public function aDelimiterInTheTextIsLiteral(): void
    {
        $team = new Team(['name' => 'R/D', 'survey_pattern' => 'Sprint %%LAST+1%% %%TEAM%%']);
        $pattern = new SurveyPattern($team, $this->survey('Sprint 41 R/D'));

        $this->assertSame('Sprint 42 R/D', $pattern->getProcessed());
    }
}
