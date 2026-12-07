<?php
/**
 * Class OrganizationsMoraleTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Organizations\Morale;
use Organizations\Periods;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class OrganizationsMoraleTest
 *
 * An organization's periods (its day shift, its weeks, the ISO year) and its morale, the small numbers hidden
 *
 * @package Tests\UnitTests
 */
class OrganizationsMoraleTest extends UnitTest
{
    #[Test]
    public function aPeriodIsAnIsoWeekShifted(): void
    {
        $periods = new Periods(2, 1);

        //--- Wed Oct 14, 2026 minus 2 days: Mon Oct 12, ISO week 42; it covers Oct 14 to Oct 20
        $this->assertSame('2026.42', $periods->key('2026-10-14'));
        $this->assertSame(['2026-10-14', '2026-10-20'], $periods->range('2026.42'));
        $this->assertSame('2026.41', $periods->key('2026-10-13'), 'Within the shift: the week before');
        $this->assertSame('2026.42', $periods->key('2026-10-14 09:30:00'), 'A datetime: its date');
    }

    #[Test]
    public function theYearIsTheIsoOne(): void
    {
        $periods = new Periods(0, 1);

        //--- Tue Dec 29, 2026 is in ISO week 53 of 2026; Fri Jan 1, 2027 too (the calendar year would say 2027)
        $this->assertSame('2026.53', $periods->key('2026-12-29'));
        $this->assertSame('2026.53', $periods->key('2027-01-01'));
        $this->assertSame('2027.01', $periods->key('2027-01-04'));
    }

    #[Test]
    public function theWeeksAreBucketed(): void
    {
        $periods = new Periods(0, 2);

        $this->assertSame('2026.41', $periods->key('2026-10-05'), 'Week 41');
        $this->assertSame('2026.41', $periods->key('2026-10-12'), 'Week 42: the same period');
        $this->assertSame('2026.43', $periods->key('2026-10-19'));
        $this->assertSame(['2026-10-05', '2026-10-18'], $periods->range('2026.41'));
        //--- 2026 has 53 ISO weeks: its last period, week 53, alone (Dec 28, 2026 to Jan 3, 2027)
        $this->assertSame('2026.53', $periods->key('2026-12-31'));
        $this->assertSame(['2026-12-28', '2027-01-03'], $periods->range('2026.53'));
    }

    #[Test]
    public function aSmallTeamIsHidden(): void
    {
        $rows = Morale::hideSmallTeams([
            self::team(1, 'Big', [4 => 3, 5 => 3]),
            self::team(2, 'Small', [1 => 2]),
            self::team(3, 'Medium', [3 => 4]),
        ]);
        $byName = array_column($rows, null, 'name');

        $this->assertTrue($byName['Small']['hidden']);
        $this->assertNull($byName['Small']['counts']);
        $this->assertNull($byName['Small']['total']);
        $this->assertNull($byName['Small']['average']);
        //--- 2 hidden votes, the period's total minus the others' would reveal them: the smallest shown one joins them
        $this->assertTrue($byName['Medium']['hidden'], 'Hidden with the small one: 6 votes together');
        $this->assertFalse($byName['Big']['hidden']);
        $this->assertSame(['Big', 'Medium', 'Small'], array_column($rows, 'name'), 'By name');
    }

    #[Test]
    public function threeSmallVotesTogetherNeedNoMoreHiding(): void
    {
        $rows = Morale::hideSmallTeams([
            self::team(1, 'A', [5 => 6]),
            self::team(2, 'B', [1 => 2]),
            self::team(3, 'C', [2 => 1]),
        ]);
        $byName = array_column($rows, null, 'name');

        $this->assertTrue($byName['B']['hidden']);
        $this->assertTrue($byName['C']['hidden']);
        $this->assertFalse($byName['A']['hidden'], '3 hidden votes: A stays');
    }

    #[Test]
    public function theViewersOwnTeamsCoverNoHiddenVotes(): void
    {
        $teams = [
            self::team(1, 'Mine small', [3 => 1]),
            self::team(2, 'Theirs small', [1 => 2]),
            self::team(3, 'Theirs big', [4 => 6]),
            self::team(4, 'Mine big', [5 => 4]),
        ];

        //--- 3 hidden votes: enough for a viewer who reads no team, nothing more hidden
        $byName = array_column(Morale::hideSmallTeams($teams), null, 'name');
        $this->assertFalse($byName['Theirs big']['hidden']);
        $this->assertFalse($byName['Mine big']['hidden']);

        //--- The owner of "Mine ...": "Mine small"'s vote known, 2 hidden votes left: "Theirs big" hides them
        $byName = array_column(Morale::hideSmallTeams($teams, [1, 4]), null, 'name');
        $this->assertTrue($byName['Theirs small']['hidden']);
        $this->assertTrue($byName['Theirs big']['hidden'], 'The total minus the known teams would reveal "Theirs small"');
        $this->assertFalse($byName['Mine big']['hidden'], 'Known to the viewer: it covers nothing');

        //--- A viewer reading all the teams: as today
        $this->assertEquals(Morale::hideSmallTeams($teams), Morale::hideSmallTeams($teams, [1, 2, 3, 4]));
    }

    #[Test]
    public function aPeriodIsHiddenWhenOnlyTheViewersTeamsCouldCoverASmallOne(): void
    {
        $byPeriod = ['2026.41' => [
            1 => ['counts' => self::counts([4 => 5]), 'surveys' => [7 => 'Mine Sprint 1']],
            2 => ['counts' => self::counts([1 => 1, 2 => 1]), 'surveys' => [8 => 'Theirs Sprint 1']],
        ]];
        $names = [1 => 'Mine', 2 => 'Theirs'];

        //--- Read by the owner of "Mine": the total minus "Mine" would reveal "Theirs"
        [$period] = Morale::periods(new Periods(0, 1), $byPeriod, $names, 1, [1]);
        $this->assertTrue($period['hidden']);
        $this->assertNull($period['counts']);
        $this->assertNull($period['average']);
        $this->assertSame(7, $period['total'], 'The number of votes only');

        //--- Read by a viewer reading none, or both: shown, "Mine" hidden with "Theirs"
        foreach ([[], [1, 2]] as $readable) {
            [$period] = Morale::periods(new Periods(0, 1), $byPeriod, $names, 1, $readable);
            $this->assertFalse($period['hidden'], json_encode($readable));
            $this->assertSame([0, 1, 1, 0, 5, 0], $period['counts']);
            $this->assertSame([true, true], array_column($period['teams'], 'hidden'));
        }
    }

    #[Test]
    public function aPeriodWithFewVotesIsHiddenAndTheRangesUseTheEarlierPeriods(): void
    {
        $byPeriod = [];
        foreach (['2026.30' => 3, '2026.31' => 4, '2026.32' => 3, '2026.33' => 5, '2026.34' => 2] as $key => $score) {
            $byPeriod[$key][1] = ['counts' => self::counts([$score => $key === '2026.34' ? 2 : 4]), 'surveys' => [7 => "Sprint $key"]];
        }

        $periods = Morale::periods(new Periods(0, 1), $byPeriod, [1 => 'Team'], 2);

        $this->assertCount(2, $periods, 'The latest 2 kept');
        $this->assertSame('2026.33', $periods[0]['key']);
        $this->assertNotNull($periods[0]['range'], 'Its range: from the 3 earlier periods, not kept');
        $this->assertSame(1, $periods[0]['status'], '5 against 3, 4, 3');
        $this->assertTrue($periods[1]['hidden'], '2 votes in the period');
        $this->assertNull($periods[1]['counts']);
        $this->assertNull($periods[1]['average']);
        $this->assertSame(2, $periods[1]['total']);
    }

    /**
     * Votes per score, 0 to 5
     *
     * @param int[] $votes Score => votes
     * @return int[]
     */
    private static function counts(array $votes): array
    {
        $counts = array_fill(0, 6, 0);
        foreach ($votes as $score => $n) {
            $counts[$score] = $n;
        }

        return $counts;
    }

    /**
     * A team's row in a period
     *
     * @param int $id
     * @param string $name
     * @param int[] $votes Score => votes
     * @return array
     */
    private static function team(int $id, string $name, array $votes): array
    {
        $counts = self::counts($votes);

        return ['id' => $id, 'name' => $name, 'surveys' => ["$name Sprint 1"], 'counts' => $counts,
            'total' => array_sum($counts), 'average' => 3.0, 'status' => 0, 'hidden' => false];
    }
}
