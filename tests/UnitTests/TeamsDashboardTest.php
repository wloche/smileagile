<?php
/**
 * Class TeamsDashboardTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use PHPUnit\Framework\Attributes\Test;
use Teams\Dashboard;
use Teams\Entity as Team;
use Teams\ViewsController;
use Tests\Core\UnitTest;

/**
 * Class TeamsDashboardTest
 *
 * The teams' cards: a team's morale, usual range, survey state and participation from its surveys; their order
 *
 * @package Tests\UnitTests
 */
class TeamsDashboardTest extends UnitTest
{
    /**
     * A survey, its votes per score
     *
     * @param string $name
     * @param string $date
     * @param int[] $counts Score => votes
     * @return array
     */
    private static function survey(string $name, string $date, array $counts): array
    {
        $counts += array_fill(0, 6, 0);
        ksort($counts);

        return ['uuid' => "uuid-$name", 'name' => $name, 'date' => $date, 'counts' => $counts, 'total' => array_sum($counts)];
    }

    #[Test]
    public function aClosedTeamAboveItsUsualRange(): void
    {
        $card = Dashboard::summarize([
            'closed' => [
                self::survey('S1', '2026-01-01', [3 => 4]),
                self::survey('S2', '2026-01-15', [3 => 2, 4 => 2]),
                self::survey('S3', '2026-01-29', [5 => 6]),
            ],
            'open' => [],
            'organizations' => [['id' => 1, 'name' => 'Org']],
        ]);

        $this->assertSame('closed', $card['state']);
        $this->assertSame(5.0, $card['average']);
        $this->assertSame(1, $card['status'], '5 against 3.25 +/- 0.25');
        $this->assertSame('S3', $card['last']['name']);
        $this->assertSame([4, 6], $card['participation']);
        $this->assertCount(3, $card['sparkline']);
        $this->assertSame('2026-01-29', $card['activity']);
    }

    #[Test]
    public function aSurveyOpenAndAnAnomaly(): void
    {
        $open = Dashboard::summarize(['closed' => [], 'open' => [self::survey('S1', '2026-02-01', [4 => 1])], 'organizations' => []]);
        $this->assertSame('open', $open['state']);
        $this->assertNull($open['average'], 'No closed survey: no morale');
        $this->assertNull($open['participation']);

        $anomaly = Dashboard::summarize(['closed' => [], 'open' => [
            self::survey('S1', '2026-02-01', []),
            self::survey('S2', '2026-02-15', []),
        ], 'organizations' => []]);
        $this->assertSame('anomaly', $anomaly['state']);
        $this->assertSame('S2', $anomaly['open'][0]['name'], 'The latest first');

        $none = Dashboard::summarize(['closed' => [], 'open' => [], 'organizations' => []]);
        $this->assertSame('none', $none['state']);
        $this->assertNull($none['activity']);
    }

    #[Test]
    public function theTeamsNeedingAnActionComeFirst(): void
    {
        $teams = [];
        foreach ([1 => 'Calm', 2 => 'Open', 3 => 'Low', 4 => 'Old'] as $id => $name) {
            $teams[] = new Team(['team_id' => $id, 'name' => $name, 'uuid' => "uuid-$id"]);
        }
        $cards = [
            1 => ['state' => 'closed', 'status' => 0, 'activity' => '2026-03-01'],
            2 => ['state' => 'open', 'status' => 0, 'activity' => '2026-01-01'],
            3 => ['state' => 'closed', 'status' => -1, 'activity' => '2026-02-01'],
            4 => ['state' => 'closed', 'status' => 0, 'activity' => '2025-12-01'],
        ];

        $sorted = array_map(fn (Team $team) => $team->getName(), ViewsController::sortByAction($teams, $cards));

        $this->assertSame(['Open', 'Low', 'Calm', 'Old'], $sorted, 'Open, below its range, then the latest activity');

        //--- A favorite: always first, even without anything to do
        $owner = new \Ownership\Entity(['ownership_id' => 9, 'user_id' => 1, 'resource' => 'teams', 'team_id' => 4, 'is_favorite' => 1]);
        $teams[3]->setAttribute('ownership', $owner);
        $sorted = array_map(fn (Team $team) => $team->getName(), ViewsController::sortByAction($teams, $cards));
        $this->assertSame(['Old', 'Open', 'Low', 'Calm'], $sorted);
    }
}
