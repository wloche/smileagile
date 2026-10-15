<?php
/**
 * Class Grid
 *
 * @package Charts
 */

namespace Charts;

use Core\Exception\Runtime;
use \Core\Settings;

/**
 * Class Grid
 *
 * The morale chart: a stacked bar per sprint, a segment per score (0 at the bottom, 5 at the top), as a share of the
 * sprint's votes (100%) or as their number; above each bar, its number of votes; below, the average's trend (the
 * averages, and their usual range). Drawn as PNG or SVG ({@see FormatterGrid}). The team's morale page draws
 * the same chart (teams.morale.js).
 *
 * @uses Votes
 * @uses Settings
 *
 * @package Charts
 */
final class Grid
{
    /** @var \Votes\Votes Votes */
    protected $_votes;

    /** @var Settings Settings */
    protected $_settings;

    /** @var FormatterGrid Formatter: GD or SVG */
    protected $_formatterGrid;

    /** @var int The number of bars, set by {@see draw()} */
    private $_nbBars = 1;

    /** @var int The bars' scale: 0 (percentages) or the largest number of votes, set by {@see draw()} */
    private $_maxVotes = 0;

    /**
     * @todo Use \Votes\Votes::getMaxVote()
     * @var int Max vote
     */
    public const VOTE_MAX = 5;

    /** @var string The bars' scales: each score's share of the votes, or their number */
    public const SCALE_PERCENT = 'percent';
    public const SCALE_VOTES = 'votes';

    /**
     * @var int[] The scores' colors (RGBA), as the vote page's cards: 0-1 red, 2-3 amber, 4-5 green; the further from
     *            the middle, the stronger. Also the morale page's (common.scss, --score-N)
     */
    public const SCORE_COLORS = [
        0 => 0xEF4444FF,
        1 => 0xFCA5A5FF,
        2 => 0xF59F0AFF,
        3 => 0xFCD34DFF,
        4 => 0x6EE7B7FF,
        5 => 0x10B77FFF,
    ];

    /** @var int The text: dark grey; the grid: light grey; the usual range: lighter grey */
    private const TEXT_COLOR = 0x374151FF;
    private const MUTED_COLOR = 0x6B7280FF;
    private const GRID_COLOR = 0xE5E7EBFF;
    private const BAND_COLOR = 0xEEF0F3FF;

    /** @var int The usual range of a sprint's average: from its previous sprints' */
    public const USUAL_RANGE_SPRINTS = 4;

    /** @var int The layout: the legend and the numbers of votes on top, the scale on the left, the sprints' names
     *           below the bars, then the trend's panel */
    private const MARGIN_TOP = 50;
    private const MARGIN_RIGHT = 12;
    private const MARGIN_LEFT = 44;
    private const NAMES_HEIGHT = 24;
    private const TREND_HEIGHT = 110;
    private const MARGIN_BOTTOM = 10;

    /** @var int The built-in fonts (GD), their SVG size: {@see Formatters\SvgGrid::text()} */
    private const FONT_SMALL = 2;
    private const FONT_LARGE = 3;

    /**
     * Grid constructor
     *
     * @param Settings $settings
     * @param \Votes\Votes $votes
     * @param FormatterGrid $formatterGrid
     */
    public function __construct(Settings $settings, \Votes\Votes $votes, FormatterGrid $formatterGrid)
    {
        $this->_settings = $settings;
        $this->_votes    = $votes;
        $this->_formatterGrid    = $formatterGrid;
        $this->_formatterGrid->init();
    }

    /**
     * Get the image
     *
     * @return false|string
     */
    final public function getImage()
    {
        return $this->_formatterGrid->getImage();
    }

    /**
     * Get @see CONTENT_TYPE
     * @return string
     * @throws Runtime
     */
    final public function getContentType(): string
    {
        return $this->_formatterGrid->getContentType();
    }

    /**
     * Draw the chart
     *
     * @param array $sprintNames The sprints' labels, by rank (1: the oldest)
     * @param string $scale {@see SCALE_PERCENT} or {@see SCALE_VOTES}
     * @param array|null $ranges The usual ranges by rank, computed on more than the sprints drawn (f.e. an
     *                           organization's: Organizations\Morale); null: from the sprints drawn
     */
    public function draw(array $sprintNames, string $scale = self::SCALE_PERCENT, ?array $ranges = null): void
    {
        $this->_nbBars = $this->getNbSprints($sprintNames);
        $aggregated = $this->_votes->getAggregatedPerSprint();
        $averages = $this->_votes->getAverages();

        $this->_maxVotes = 0;
        if ($scale === self::SCALE_VOTES) {
            $max = 1;
            for ($sprint = 1; $sprint <= $this->_nbBars; ++$sprint) {
                $max = max($max, array_sum($aggregated[$sprint] ?? []));
            }
            $this->_maxVotes = self::niceMax($max);
        }

        $this->drawLegend();
        $this->drawScale();
        for ($sprint = 1; $sprint <= $this->_nbBars; ++$sprint) {
            $this->drawSprint($sprint, $aggregated[$sprint] ?? [], (string) ($sprintNames[$sprint] ?? ''));
        }
        $this->drawTrend(array_slice($averages, 0, $this->_nbBars, true), $ranges);
    }

    /**
     * The number of bars: the sprints with a name (a team with 3 surveys: 3 bars, not 10)
     *
     * @param array $sprintNames
     * @return int
     */
    private function getNbSprints(array $sprintNames): int
    {
        $nb = $this->_votes->getNbSurveys();
        if (count($sprintNames) > 0) {
            $nb = min($nb, max(array_keys($sprintNames)));
        }

        return max(1, $nb);
    }

    /**
     * A round top for the scale of the numbers of votes: 4 steps of 1, 2, 5, 10, 20...
     *
     * @param int $max The largest number of votes
     * @return int
     */
    public static function niceMax(int $max): int
    {
        $step = 1;
        foreach ([1, 2, 5, 10, 20, 50, 100, 200, 500, 1000] as $step) {
            if ($step * 4 >= $max) {
                break;
            }
        }

        return $step * 4;
    }

    /**
     * The legend, on top: a square per score
     */
    private function drawLegend(): void
    {
        $x = self::MARGIN_LEFT;
        foreach (self::SCORE_COLORS as $score => $color) {
            $this->_formatterGrid->filledRectangle($x, 8, $x + 12, 20, $color);
            $this->_formatterGrid->text(self::FONT_SMALL, $x + 16, 7, (string) $score, self::TEXT_COLOR);
            $x += 36;
        }
    }

    /**
     * The bars' scale: 0% to 100% or 0 to the round top of the numbers of votes, a line every quarter
     */
    private function drawScale(): void
    {
        $w = $this->_settings->chart->width;
        for ($quarter = 0; $quarter <= 4; ++$quarter) {
            $y = $this->getY($quarter / 4);
            $this->_formatterGrid->line(self::MARGIN_LEFT, $y, $w - self::MARGIN_RIGHT, $y, self::GRID_COLOR);
            $label = $this->_maxVotes
                ? (string) ($this->_maxVotes * $quarter / 4)
                : ($quarter * 25) . '%';
            $this->_formatterGrid->text(
                self::FONT_SMALL,
                self::MARGIN_LEFT - 6 - $this->textWidth(self::FONT_SMALL, $label), $y - 6,
                $label, self::MUTED_COLOR
            );
        }
    }

    /**
     * A sprint: its stacked bar, its number of votes above, its name below
     *
     * @param int $sprint Its rank, from 1
     * @param array $votes Score => number of votes
     * @param string $name
     */
    private function drawSprint(int $sprint, array $votes, string $name): void
    {
        $center = $this->getX($sprint);
        $half = (int) min(30, $this->getSlotWidth() * .3);

        $total = array_sum($votes);
        if ($total > 0) {
            //--- From the bottom (0) to the top (5): each score's share, or number; the last one closes the bar (no
            //--- rounding gap)
            $height = $this->_maxVotes ? $total / $this->_maxVotes : 1;
            $bottom = $this->getY(0);
            $cumulated = 0;
            foreach (self::SCORE_COLORS as $score => $color) {
                $n = $votes[$score] ?? 0;
                if ($n === 0) {
                    continue;
                }
                $cumulated += $n;
                $top = $this->getY($height * $cumulated / $total);
                $this->_formatterGrid->filledRectangle($center - $half, $top, $center + $half, $bottom, $color);
                $bottom = $top;
            }

            $count = 'n=' . $total;
            $this->_formatterGrid->text(
                self::FONT_SMALL, $center - (int) ($this->textWidth(self::FONT_SMALL, $count) / 2), $this->getY($height) - 16,
                $count, self::MUTED_COLOR
            );
        } else {
            //--- No vote: a dash in the middle
            $this->_formatterGrid->text(self::FONT_LARGE, $center - 3, $this->getY(.1) - 7, '-', self::MUTED_COLOR);
        }

        //--- Its name, below; shortened to its slot
        $maxChars = max(3, (int) ($this->getSlotWidth() / ImageFontWidth(self::FONT_SMALL)) - 1);
        if (mb_strlen($name) > $maxChars) {
            $name = mb_substr($name, 0, $maxChars - 1) . '.';
        }
        $this->_formatterGrid->text(
            self::FONT_SMALL, $center - (int) ($this->textWidth(self::FONT_SMALL, $name) / 2), $this->getY(0) + 6,
            $name, self::TEXT_COLOR
        );
    }

    /**
     * The average's trend, below the bars (as Strava's weekly effort): each sprint's usual range, a band from the
     * previous sprints' averages ({@see usualRanges()}); the averages as points: hollow within their range, filled green
     * above it, red below it; the latest one filled
     *
     * @param array $averages Rank => average, null without votes
     * @param array|null $ranges Rank => usual range; null: from these averages
     */
    private function drawTrend(array $averages, ?array $ranges = null): void
    {
        $w = $this->_settings->chart->width;

        //--- The usual range: a band for each run of sprints having one
        $ranges = $ranges ?? self::usualRanges($averages);
        $run = [];
        foreach ($ranges + [PHP_INT_MAX => null] as $sprint => $range) {
            if ($range !== null) {
                $run[$sprint] = $range;
                continue;
            }
            if (count($run) === 1) {
                $sprint1 = array_key_first($run);
                [$low, $high] = $run[$sprint1];
                $half = (int) ($this->getSlotWidth() * .25);
                $this->_formatterGrid->filledRectangle(
                    $this->getX($sprint1) - $half, $this->getTrendY($high), $this->getX($sprint1) + $half, $this->getTrendY($low),
                    self::BAND_COLOR
                );
            } elseif (count($run) > 1) {
                $points = [];
                foreach ($run as $r => [$low, $high]) {
                    $points[] = [$this->getX($r), $this->getTrendY($high)];
                }
                foreach (array_reverse($run, true) as $r => [$low, $high]) {
                    $points[] = [$this->getX($r), $this->getTrendY($low)];
                }
                $this->_formatterGrid->filledPolygon($points, self::BAND_COLOR);
            }
            $run = [];
        }

        //--- Its scale: 0 to 5, a line at 0, 2.5 and 5
        foreach ([0, 2.5, 5] as $value) {
            $y = $this->getTrendY($value);
            $this->_formatterGrid->line(self::MARGIN_LEFT, $y, $w - self::MARGIN_RIGHT, $y, self::GRID_COLOR);
            $label = (string) $value;
            $this->_formatterGrid->text(
                self::FONT_SMALL, self::MARGIN_LEFT - 6 - $this->textWidth(self::FONT_SMALL, $label), $y - 6,
                $label, self::MUTED_COLOR
            );
        }

        //--- The averages: a point each, its value above
        $latest = null;
        foreach ($averages as $sprint => $average) {
            if ($average !== null) {
                $latest = $sprint;
            }
        }
        foreach ($averages as $sprint => $average) {
            if ($average === null) {
                continue;
            }
            $x = $this->getX($sprint);
            $y = $this->getTrendY($average);
            $status = self::rangeStatus($average, $ranges[$sprint] ?? null);
            if ($status > 0) {
                $this->_formatterGrid->circle($x, $y, 5, self::SCORE_COLORS[5]);
            } elseif ($status < 0) {
                $this->_formatterGrid->circle($x, $y, 5, self::SCORE_COLORS[0]);
            } elseif ($sprint === $latest) {
                $this->_formatterGrid->circle($x, $y, 5, self::TEXT_COLOR);
            } else {
                $this->_formatterGrid->circle($x, $y, 5, self::TEXT_COLOR, 0xFFFFFFFF);
            }
            $label = number_format($average, 1);
            $this->_formatterGrid->text(
                self::FONT_SMALL, $x - (int) ($this->textWidth(self::FONT_SMALL, $label) / 2), $y - 20,
                $label, self::TEXT_COLOR
            );
        }
    }

    /**
     * Each sprint's usual range: the averages of its previous sprints (up to {@see USUAL_RANGE_SPRINTS}, the sprints
     * without votes left out), their mean plus or minus their standard deviation (a quarter of a point at least)
     *
     * @param array $averages Rank => average, null without votes
     * @return array Rank => [low, high] (0 to 5), null with less than 2 previous averages
     */
    public static function usualRanges(array $averages): array
    {
        $ranges = [];
        $previous = [];
        foreach ($averages as $sprint => $average) {
            $ranges[$sprint] = null;
            if (count($previous) >= 2) {
                $mean = array_sum($previous) / count($previous);
                $variance = array_sum(array_map(fn ($a) => ($a - $mean) ** 2, $previous)) / count($previous);
                $half = max(sqrt($variance), .25);
                $ranges[$sprint] = [max(0, round($mean - $half, 2)), min(self::VOTE_MAX, round($mean + $half, 2))];
            }
            if ($average !== null) {
                $previous[] = $average;
                $previous = array_slice($previous, -self::USUAL_RANGE_SPRINTS);
            }
        }

        return $ranges;
    }

    /**
     * An average compared to its usual range
     *
     * @param float $average
     * @param array|null $range [low, high], {@see usualRanges()}
     * @return int 1: above, -1: below, 0: within (or no range)
     */
    public static function rangeStatus(float $average, ?array $range): int
    {
        if ($range === null) {
            return 0;
        }

        return $average > $range[1] ? 1 : ($average < $range[0] ? -1 : 0);
    }

    /**
     * The width of a sprint's slot
     *
     * @return float
     */
    private function getSlotWidth(): float
    {
        $w = $this->_settings->chart->width;

        return ($w - self::MARGIN_LEFT - self::MARGIN_RIGHT) / $this->_nbBars;
    }

    /**
     * X of a sprint: the middle of its slot
     *
     * @param int $sprint Its rank, from 1
     * @return int
     */
    private function getX(int $sprint): int
    {
        return (int) (self::MARGIN_LEFT + $this->getSlotWidth() * ($sprint - .5));
    }

    /**
     * Y of a bar's height
     *
     * @param float $share 0 to 1: of 100%, or of the scale's top
     * @return int
     */
    private function getY(float $share): int
    {
        $bottom = $this->_settings->chart->height - self::MARGIN_BOTTOM - self::TREND_HEIGHT - self::NAMES_HEIGHT;

        return (int) round($bottom - ($bottom - self::MARGIN_TOP) * $share);
    }

    /**
     * Y of an average, in the trend's panel
     *
     * @param float $average 0 to 5
     * @return int
     */
    private function getTrendY(float $average): int
    {
        $bottom = $this->_settings->chart->height - self::MARGIN_BOTTOM;
        //--- Room for the values above the points
        $top = $bottom - self::TREND_HEIGHT + 22;

        return (int) round($bottom - ($bottom - $top) * max(0, min(self::VOTE_MAX, $average)) / self::VOTE_MAX);
    }

    /**
     * A text's width with a built-in font
     *
     * @param int $font
     * @param string $text
     * @return int
     */
    private function textWidth(int $font, string $text): int
    {
        return ImageFontWidth($font) * mb_strlen($text);
    }

}
