<?php
/**
 * Class Morale
 *
 * @package Organizations
 */

declare(strict_types=1);

namespace Organizations;

use Charts\Grid;

/**
 * Class Morale
 *
 * The morale of organizations: their teams' closed surveys grouped by period ({@see Periods}), the votes per score of
 * each period, overall and per team. Two queries for any number of organizations, none per survey.
 *
 * Small numbers are hidden (anonymity): a team with fewer than {@see MIN_VOTES} votes in a period shows no split nor
 * average; when the votes hidden in a period would be fewer than {@see MIN_VOTES} (one small team, the others shown:
 * the period's total minus theirs would reveal it), the next smallest teams are hidden too; a period with fewer votes
 * than that in all shows no split nor average either. The hidden numbers never leave the server.
 *
 * The teams the viewer can read (theirs, all for a TEAMS.ADMIN) are known to them, from their own pages: they cover no
 * other team's votes. While the hidden votes of the teams the viewer can't read are fewer than {@see MIN_VOTES}, the
 * next smallest of these teams is hidden too, or, none left, the period's split and average.
 *
 * @package Organizations
 */
class Morale
{
    /** The fewest votes shown as a split or an average */
    public const int MIN_VOTES = 3;


    /**
     * @param \PDO $db
     */
    public function __construct(private readonly \PDO $db)
    {
    }

    /**
     * The morale of some organizations
     *
     * @param Entity[] $organizations
     * @param int $periods The periods kept, the latest ones (their usual ranges computed on all)
     * @param int $userId The viewer: the teams they can read hide nothing ({@see readableTeams()})
     * @return array[] Organization ID => [
     *     teams: the attached teams, by name: [id, name],
     *     weeks: weeks per period,
     *     periods: the oldest first: [key, from, to, label, name, counts (null: hidden), total, average (null: hidden or
     *         no vote), range ([low, high] or null), status (1 above its usual range, -1 below, 0), hidden,
     *         teams: [id, name, surveys (names), counts, total, average, status, hidden] (a team without a closed
     *         survey in the period: not listed)]
     * ]
     */
    public function get(array $organizations, int $periods, int $userId): array
    {
        $byId = [];
        foreach ($organizations as $organization) {
            $byId[$organization->getId()] = $organization;
        }
        if (!$byId) {
            return [];
        }
        $in = implode(',', array_fill(0, count($byId), '?'));
        $ids = array_keys($byId);

        $result = [];
        foreach ($byId as $id => $organization) {
            $result[$id] = ['teams' => [], 'weeks' => Periods::of($organization)->getWeeks(), 'periods' => []];
        }

        //--- The attached teams
        $stmt = $this->db->prepare("SELECT ot.organization_id, t.team_id, t.name
            FROM organization_team ot JOIN team t ON t.team_id = ot.team_id
            WHERE ot.organization_id IN ($in) ORDER BY t.name, t.team_id");
        $stmt->execute($ids);
        $names = [];
        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            $result[(int) $row['organization_id']]['teams'][] = ['id' => (int) $row['team_id'], 'name' => $row['name']];
            $names[(int) $row['team_id']] = $row['name'];
        }

        //--- Their closed surveys' votes per score, the oldest first
        $date = \Surveys\Mapper::dateSql('s');
        $stmt = $this->db->prepare("SELECT ot.organization_id, s.team_id, s.survey_id, s.name,
                {$date} AS d, v.happiness, COUNT(v.vote_id) AS n
            FROM organization_team ot
            JOIN survey s ON s.team_id = ot.team_id AND s.is_closed = 1
            LEFT JOIN vote v ON v.survey_id = s.survey_id
            WHERE ot.organization_id IN ($in)
            GROUP BY ot.organization_id, s.team_id, s.survey_id, s.name, d, v.happiness
            ORDER BY d, s.survey_id");
        $stmt->execute($ids);

        $raw = [];
        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            $orgId = (int) $row['organization_id'];
            $key = Periods::of($byId[$orgId])->key((string) $row['d']);
            $teamId = (int) $row['team_id'];
            $team = &$raw[$orgId][$key][$teamId];
            $team ??= ['counts' => array_fill(0, Grid::VOTE_MAX + 1, 0), 'surveys' => []];
            $team['surveys'][(int) $row['survey_id']] = $row['name'];
            if ($row['happiness'] !== null) {
                $team['counts'][(int) $row['happiness']] += (int) $row['n'];
            }
            unset($team);
        }

        //--- The teams the viewer can read
        $readable = self::readableTeams($this->db, $userId, array_keys($names));

        foreach ($raw as $orgId => $byPeriod) {
            $result[$orgId]['periods'] = self::periods(Periods::of($byId[$orgId]), $byPeriod, $names, $periods, $readable);
        }

        return $result;
    }

    /**
     * An organization's periods, from its teams' votes
     *
     * @param Periods $periods
     * @param array $byPeriod Key => team ID => [counts, surveys]
     * @param string[] $names Team ID => name
     * @param int $kept The latest periods kept
     * @param int[] $readable The teams the viewer can read
     * @return array {@see get()}
     */
    public static function periods(Periods $periods, array $byPeriod, array $names, int $kept, array $readable = []): array
    {
        ksort($byPeriod);

        //--- Each team's averages, period after period: its own usual range
        $teamAverages = [];
        foreach ($byPeriod as $key => $teams) {
            foreach ($teams as $teamId => $team) {
                //--- A small period: no average to compare with (it would leak through the range)
                $teamAverages[$teamId][$key] = array_sum($team['counts']) >= self::MIN_VOTES ? self::average($team['counts']) : null;
            }
        }
        $teamStatuses = [];
        foreach ($teamAverages as $teamId => $averages) {
            $ranks = array_values($averages);
            $ranges = Grid::usualRanges(array_combine(range(1, count($ranks)), $ranks));
            $i = 0;
            foreach ($averages as $key => $average) {
                ++$i;
                $teamStatuses[$teamId][$key] = $average === null ? 0 : Grid::rangeStatus($average, $ranges[$i] ?? null);
            }
        }

        $result = [];
        foreach ($byPeriod as $key => $teams) {
            [$from, $to] = $periods->range($key);
            $counts = array_fill(0, Grid::VOTE_MAX + 1, 0);
            $rows = [];
            foreach ($teams as $teamId => $team) {
                foreach ($team['counts'] as $score => $n) {
                    $counts[$score] += $n;
                }
                $rows[] = [
                    'id'      => $teamId,
                    'name'    => $names[$teamId] ?? '',
                    'surveys' => array_values($team['surveys']),
                    'counts'  => $team['counts'],
                    'total'   => array_sum($team['counts']),
                    'average' => self::average($team['counts']),
                    'status'  => $teamStatuses[$teamId][$key] ?? 0,
                    'hidden'  => false,
                ];
            }
            $total = array_sum($counts);
            $teamRows = self::hideSmallTeams($rows, $readable);

            //--- The hidden votes of the teams the viewer can't read: too few left, the period's total would reveal them
            $totals = array_column($rows, 'total', 'id');
            $unknown = 0;
            foreach ($teamRows as $row) {
                if ($row['hidden'] && !in_array($row['id'], $readable, true)) {
                    $unknown += $totals[$row['id']];
                }
            }

            $result[] = [
                'key'     => $key,
                'from'    => $from,
                'to'      => $to,
                'label'   => $periods->label($key),
                'name'    => $periods->name($key),
                'counts'  => $counts,
                'total'   => $total,
                'average' => self::average($counts),
                'hidden'  => ($total > 0 && $total < self::MIN_VOTES) || ($unknown > 0 && $unknown < self::MIN_VOTES),
                'teams'   => $teamRows,
            ];
        }

        //--- The usual ranges, on all the periods (not only the ones kept)
        $averages = [];
        foreach ($result as $i => $period) {
            $averages[$i + 1] = $period['hidden'] ? null : $period['average'];
        }
        $ranges = Grid::usualRanges($averages);
        foreach ($result as $i => &$period) {
            $period['range'] = $ranges[$i + 1];
            $period['status'] = $averages[$i + 1] === null ? 0 : Grid::rangeStatus($averages[$i + 1], $period['range']);
            if ($period['hidden']) {
                $period['counts'] = null;
                $period['average'] = null;
            }
        }
        unset($period);

        return array_slice($result, -max(1, $kept));
    }

    /**
     * The teams too small to show, hidden: under {@see MIN_VOTES} votes, then the next smallest while the hidden votes
     * would be revealed by the period's total (fewer than {@see MIN_VOTES}); then the same with the teams the viewer
     * can't read only: the ones they can read are known to them, they cover nothing
     *
     * @param array $rows The period's teams
     * @param int[] $readable The teams the viewer can read
     * @return array The teams, by name, the hidden ones without their split nor average
     */
    public static function hideSmallTeams(array $rows, array $readable = []): array
    {
        $hidden = 0;
        foreach ($rows as &$row) {
            if ($row['total'] > 0 && $row['total'] < self::MIN_VOTES) {
                $row['hidden'] = true;
                $hidden += $row['total'];
            }
        }
        unset($row);

        //--- The smallest shown teams join the hidden ones until their votes can't be told apart
        self::hideNext($rows, $hidden, fn (array $row): bool => true);

        //--- The same with the teams the viewer can't read: the others' votes are known to them
        $unreadable = fn (array $row): bool => !in_array($row['id'], $readable, true);
        $unknown = array_sum(array_column(array_filter($rows, fn ($row) => $row['hidden'] && $unreadable($row)), 'total'));
        self::hideNext($rows, $unknown, $unreadable);

        foreach ($rows as &$row) {
            if ($row['hidden']) {
                $row['counts'] = null;
                $row['total'] = null;
                $row['average'] = null;
                $row['status'] = 0;
            }
        }
        unset($row);

        usort($rows, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return $rows;
    }

    /**
     * The smallest shown teams hidden, among some, while the hidden votes are fewer than {@see MIN_VOTES}
     *
     * @param array $rows The period's teams
     * @param int $hidden The hidden votes
     * @param callable(array): bool $among The teams that may be hidden
     */
    private static function hideNext(array &$rows, int $hidden, callable $among): void
    {
        $shown = array_keys(array_filter($rows, fn ($row) => !$row['hidden'] && $row['total'] > 0 && $among($row)));
        usort($shown, fn ($a, $b) => $rows[$a]['total'] <=> $rows[$b]['total']);
        while ($hidden > 0 && $hidden < self::MIN_VOTES && $shown) {
            $i = array_shift($shown);
            $rows[$i]['hidden'] = true;
            $hidden += $rows[$i]['total'];
        }
    }

    /**
     * The teams a user can read (their morale, their comments): the ones they own, all for a TEAMS.ADMIN
     *
     * @param \PDO $db
     * @param int $userId
     * @param int[] $teamIds
     * @return int[]
     */
    public static function readableTeams(\PDO $db, int $userId, array $teamIds): array
    {
        $teamIds = array_values(array_unique(array_map('intval', $teamIds)));
        if (!$teamIds) {
            return [];
        }

        $stmt = $db->prepare('SELECT 1 FROM role WHERE user_id = ? AND role = ?');
        $stmt->execute([$userId, \Auth\Acl::ROLE_TEAMS_ADMIN]);
        if ($stmt->fetchColumn()) {
            return $teamIds;
        }

        $in = implode(',', array_fill(0, count($teamIds), '?'));
        $stmt = $db->prepare("SELECT team_id FROM ownership WHERE resource = 'teams' AND user_id = ? AND team_id IN ($in)");
        $stmt->execute(array_merge([$userId], $teamIds));

        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * The average of some votes per score
     *
     * @param int[] $counts
     * @return float|null Null without votes
     */
    private static function average(array $counts): ?float
    {
        $total = array_sum($counts);
        if (!$total) {
            return null;
        }
        $sum = 0;
        foreach ($counts as $score => $n) {
            $sum += $score * $n;
        }

        return round($sum / $total, 2);
    }
}
