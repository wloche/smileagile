<?php
/**
 * Class Periods
 *
 * @package Organizations
 */

declare(strict_types=1);

namespace Organizations;

use Core\Locale;

/**
 * Class Periods
 *
 * An organization's periods: its surveys grouped by ISO week, shifted by its day shift (a survey opened a few days
 * after its sprint's start counts in the sprint's week), the weeks bucketed by its weeks to aggregate (1 to 3). The
 * one place for the organization's chart, its morale page, its card and the AI assistants' overview.
 *
 * @package Organizations
 */
final class Periods
{
    /** Days subtracted from a survey's date before its week is taken */
    private int $_dayShift;

    /** Weeks per period */
    private int $_weeks;

    /**
     * @param int $dayShift
     * @param int $aggregatedWeeks
     */
    public function __construct(int $dayShift, int $aggregatedWeeks)
    {
        $this->_dayShift = max(0, $dayShift);
        $this->_weeks = max(1, $aggregatedWeeks);
    }

    /**
     * An organization's periods
     *
     * @param Entity $organization
     * @return self
     */
    public static function of(Entity $organization): self
    {
        return new self($organization->getDayShift(), $organization->getAggregatedWeeks());
    }

    /**
     * The period of a date: the ISO year and the first ISO week of its bucket, f.e. "2026.41"
     *
     * The ISO year (not the calendar one): a Dec 29 in the next year's week 1 belongs to that year's week 1
     *
     * @param string $date Y-m-d (a datetime: its date)
     * @return string
     */
    public function key(string $date): string
    {
        $shifted = (new \DateTimeImmutable(substr($date, 0, 10)))->modify('-' . $this->_dayShift . ' days');
        $week = (int) $shifted->format('W');
        $week = intdiv($week - 1, $this->_weeks) * $this->_weeks + 1;

        return $shifted->format('o') . '.' . sprintf('%02d', $week);
    }

    /**
     * The surveys' dates a period covers: its weeks, shifted back by the day shift; the year's last period may be
     * shorter (its weeks stop at the ISO year's end)
     *
     * @param string $key {@see key()}
     * @return string[] [from, to], Y-m-d
     */
    public function range(string $key): array
    {
        [$year, $week] = array_map('intval', explode('.', $key));
        $weeksInYear = (int) (new \DateTimeImmutable("$year-12-28"))->format('W');
        $lastWeek = min($weeksInYear, $week + $this->_weeks - 1);

        $from = (new \DateTimeImmutable())->setISODate($year, $week, 1)->modify('+' . $this->_dayShift . ' days');
        $to = (new \DateTimeImmutable())->setISODate($year, $lastWeek, 7)->modify('+' . $this->_dayShift . ' days');

        return [$from->format('Y-m-d'), $to->format('Y-m-d')];
    }

    /**
     * A period's short label: its first day, f.e. "Oct 6" (the bars' names)
     *
     * @param string $key
     * @return string
     */
    public function label(string $key): string
    {
        return Locale::shortDate($this->range($key)[0]);
    }

    /**
     * A period's name: its first and last days, f.e. "Oct 6 – Oct 19, 2026"
     *
     * @param string $key
     * @return string
     */
    public function name(string $key): string
    {
        [$from, $to] = $this->range($key);

        //--- The dash outside the translation (xgettext drops it from a msgid); 1$ the days, 2$ the year
        return sprintf(_('%1$s, %2$s'), Locale::shortDate($from) . ' – ' . Locale::shortDate($to), substr($to, 0, 4));
    }

    /**
     * Weeks per period
     *
     * @return int
     */
    public function getWeeks(): int
    {
        return $this->_weeks;
    }
}
