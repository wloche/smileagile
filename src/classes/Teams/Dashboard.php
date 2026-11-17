<?php
/**
 * Class Dashboard
 *
 * @package Teams
 */

declare(strict_types=1);

namespace Teams;

use Charts\Grid;

/**
 * Class Dashboard
 *
 * The cards of the teams' page (teams.html): per team, its last closed surveys' votes per score (the morale, its usual
 * range, a sparkline), its open survey, its participation, its organizations. Two queries for all the teams, none per
 * team.
 *
 * @package Teams
 */
class Dashboard
{
    /** @var int The closed surveys read per team: the sparkline's, and the previous ones of its usual range */
    public const CLOSED_SURVEYS = Grid::USUAL_RANGE_SPRINTS + 6;

    /** @var int The sparkline: the last closed surveys */
    public const SPARKLINE_SURVEYS = 6;

    /** @var int The participation: the numbers of votes of the last closed surveys */
    public const PARTICIPATION_SURVEYS = 4;

    private \PDO $_db;

    /**
     * @param \PDO $db
     */
    public function __construct(\PDO $db)
    {
        $this->_db = $db;
    }

    /**
     * The cards' data of some teams
     *
     * @param int[] $teamIds
     * @return array[] Team ID => [
     *     sprints: the last closed surveys, the oldest first: [name, date, counts (score => votes), total, average],
     *     sparkline: the last ones of sprints,
     *     average: the last closed survey's (null: no vote, no survey), status: 1 above its usual range, -1 below, 0,
     *     open: the open surveys, the latest first: [uuid, name, date, total],
     *     last: the last closed survey: [uuid, name, date, total] or null,
     *     participation: [min, max] votes of the last closed surveys, or null,
     *     organizations: [id, name, owner_id],
     *     activity: the latest survey's date, null without survey,
     *     state: "open", "anomaly" (more than one open), "closed" or "none"
     * ]
     */
    public function getCards(array $teamIds): array
    {
        $teamIds = array_values(array_unique(array_map('intval', $teamIds)));
        if (!$teamIds) {
            return [];
        }

        $cards = [];
        foreach ($teamIds as $id) {
            $cards[$id] = ['closed' => [], 'open' => [], 'organizations' => []];
        }

        //--- The recent surveys of each team, open and closed apart, their votes per score
        $in = implode(',', array_fill(0, count($teamIds), '?'));
        $sql = "SELECT r.team_id, r.survey_id, r.uuid, r.name, r.is_closed, r.d, v.happiness, COUNT(v.vote_id) AS n
            FROM (
                SELECT s.team_id, s.survey_id, s.uuid, s.name, s.is_closed, COALESCE(s.valid_from, s.created_on) AS d,
                    ROW_NUMBER() OVER (
                        PARTITION BY s.team_id, s.is_closed
                        ORDER BY COALESCE(s.valid_from, s.created_on) DESC, s.survey_id DESC
                    ) AS rk
                FROM survey s
                WHERE s.team_id IN ($in)
            ) r
            LEFT JOIN vote v ON v.survey_id = r.survey_id
            WHERE r.rk <= ?
            GROUP BY r.team_id, r.survey_id, r.uuid, r.name, r.is_closed, r.d, v.happiness
            ORDER BY r.team_id, r.d, r.survey_id";
        $stmt = $this->_db->prepare($sql);
        $stmt->execute(array_merge($teamIds, [self::CLOSED_SURVEYS]));

        $surveys = [];
        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            $key = (int) $row['survey_id'];
            if (!isset($surveys[$key])) {
                $surveys[$key] = [
                    'team_id' => (int) $row['team_id'],
                    'closed'  => (bool) $row['is_closed'],
                    'uuid'    => $row['uuid'],
                    'name'    => $row['name'],
                    'date'    => substr((string) $row['d'], 0, 10),
                    'counts'  => array_fill(0, Grid::VOTE_MAX + 1, 0),
                ];
            }
            if ($row['happiness'] !== null) {
                $surveys[$key]['counts'][(int) $row['happiness']] = (int) $row['n'];
            }
        }
        foreach ($surveys as $survey) {
            $survey['total'] = array_sum($survey['counts']);
            $cards[$survey['team_id']][$survey['closed'] ? 'closed' : 'open'][] = $survey;
        }

        //--- Their organizations
        $stmt = $this->_db->prepare("SELECT ot.team_id, o.organization_id, o.name, o.user_id
            FROM organization_team ot JOIN organization o ON o.organization_id = ot.organization_id
            WHERE ot.team_id IN ($in) ORDER BY o.name");
        $stmt->execute($teamIds);
        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            $cards[(int) $row['team_id']]['organizations'][] = [
                'id' => (int) $row['organization_id'], 'name' => $row['name'], 'owner_id' => (int) $row['user_id'],
            ];
        }

        return array_map([self::class, 'summarize'], $cards);
    }

    /**
     * A card from its team's surveys
     *
     * @param array $card closed and open surveys (the oldest first), organizations
     * @return array {@see getCards()}
     */
    public static function summarize(array $card): array
    {
        $sprints = [];
        foreach ($card['closed'] as $survey) {
            $sum = 0;
            foreach ($survey['counts'] as $score => $n) {
                $sum += $score * $n;
            }
            $sprints[] = [
                'name'    => $survey['name'],
                'uuid'    => $survey['uuid'],
                'date'    => $survey['date'],
                'counts'  => $survey['counts'],
                'total'   => $survey['total'],
                'average' => $survey['total'] ? round($sum / $survey['total'], 2) : null,
            ];
        }

        $averages = [];
        foreach ($sprints as $i => $sprint) {
            $averages[$i + 1] = $sprint['average'];
        }
        $last = $sprints ? end($sprints) : null;
        $status = 0;
        if ($last !== null && $last['average'] !== null) {
            $ranges = Grid::usualRanges($averages);
            $status = Grid::rangeStatus($last['average'], $ranges[count($sprints)] ?? null);
        }

        $totals = array_column(array_slice($sprints, -self::PARTICIPATION_SURVEYS), 'total');
        $open = array_reverse($card['open']);
        $dates = array_merge(array_column($sprints, 'date'), array_column($open, 'date'));

        return [
            'sprints'       => $sprints,
            'sparkline'     => array_slice($sprints, -self::SPARKLINE_SURVEYS),
            'average'       => $last['average'] ?? null,
            'status'        => $status,
            'open'          => array_map(fn ($s) => array_intersect_key($s, array_flip(['uuid', 'name', 'date', 'total'])), $open),
            'last'          => $last ? array_intersect_key($last, array_flip(['uuid', 'name', 'date', 'total'])) : null,
            'participation' => $totals ? [min($totals), max($totals)] : null,
            'organizations' => $card['organizations'],
            'activity'      => $dates ? max($dates) : null,
            'state'         => count($open) > 1 ? 'anomaly' : (count($open) === 1 ? 'open' : ($last ? 'closed' : 'none')),
        ];
    }

}
