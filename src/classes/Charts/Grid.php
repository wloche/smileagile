<?php
/**
 * Class Grid
 *
 * @package Charts
 */

namespace Charts;

use Core\Exception\Runtime;
use \Core\Settings;
use phpDocumentor\Reflection\Types\This;

/**
 * Class Grid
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

    /**
     * @todo Use \Votes\Votes::getMaxVote()
     * @var int Max vote
     */
    public const VOTE_MAX = 5;

    /**
     * Grid constructor
     *
     * @param Settings $settings
     * @param \Votes\Votes $votes
     */
    public function __construct(Settings $settings, \Votes\Votes $votes, FormatterGrid $formatterGrid)
    {
        $this->_settings = $settings;
        $this->_votes    = $votes;
        $this->_formatterGrid    = $formatterGrid;
        $this->_formatterGrid->init();
        $this->_axis();
    }

    /**
     * Get the PNG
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
     * Draw the axis
     */
    protected function _axis()
    {
        //--- Axis
        $c = $this->_settings->axis->color;
//        $c = $this->_colorAllocateHex($this->_settings->axis->color);

        $m = $this->_settings->grid->margin;
        $w = $this->_settings->chart->width;
        $h = $this->_settings->chart->height;
        $t = $this->_settings->axis->thickness;
        $ah = $this->_settings->axis->arrow_height;
        $aw = $this->_settings->axis->arrow_width;

        //- Votes axis
        //### imagefilledrectangle($this->_image, $m-$t/2, $ah, $m+$t/2, $h-$m, $c);
        $this->_formatterGrid->filledRectangle($m-$t/2, $ah, $m+$t/2, $h-$m, $c);
        //- Sprints axis
        //### imagefilledrectangle($this->_image, $m, $h-$m-$t/2, $w-$ah, $h-$m+$t/2, $c);
        $this->_formatterGrid->filledRectangle($m, $h-$m-$t/2, $w-$ah, $h-$m+$t/2, $c);

        //--- Grid
        $ep = $this->_settings->grid->extra_pixels;
//        $c = $this->_colorAllocateHex($this->_settings->grid->color);

        //- Sprints grid
        for ($sp = 1; $sp <= $this->_votes->getNbSurveys(); ++$sp) {
            $this->_formatterGrid->line($this->_getAbs($sp), 0, $this->_getAbs($sp), $h-$m + $ep, $c);
        }

        //- Votes grid
        for ($v = 1; $v <= self::VOTE_MAX; ++$v) {
            $this->_formatterGrid->line($m - $ep, $this->_getOrd($v), $w, $this->_getOrd($v), $c);
        }

        //--- Arrows

        //- Sprint arrow
        $x0 = $w-1;
        $y0 = $h-$m;

        $points = [
            [$x0-$ah, $y0-$aw], // x1, y1
            [$x0,     $y0],     // x2, y2
            [$x0-$ah, $y0+$aw], // x3, y3
        ];
        $this->_formatterGrid->filledPolygon($points, $c);

        //- Votes arrow
        $x0 = $m;
        $y0 = 0;

        $points = [
            [$x0-$aw, $y0+$ah], // x1, y1
            [$x0,     $y0],     // x2, y2
            [$x0+$aw, $y0+$ah], // x3, y3
        ];
        $this->_formatterGrid->filledPolygon($points, $c);
    }

    /**
     * Get X based on the sprint
     *
     * @param int $sprint 1-10
     *
     * @return int
     */
    protected function _getAbs($sprint): int
    {
        $numSp = $this->_votes->getNbSurveys();
        if ($sprint > $numSp || $sprint < 0) {
            throw new \OutOfBoundsException("Sprint must be between 0 and $numSp");
        }

        $m = $this->_settings->grid->margin;
        $w = $this->_settings->chart->width;

        return (int) (($w - $m) * ($sprint - .5) / $numSp) + $m;
    }

    /**
     * Get Y given a vote
     *
     * @param int $vote 0-{VOTE_MAX}
     *
     * @return int
     */
    protected function _getOrd($vote)
    {
//        if ($vote > self::VOTE_MAX || $vote < 0) {
//            throw new OutOfBoundsException('Vote must be between 0 and ' . self::VOTE_MAX);
//        }

        $m = $this->_settings->grid->margin;
        $h = $this->_settings->chart->height;

        return $h - $m - (int) (($h - $m) * $vote / (self::VOTE_MAX + .5));
    }


    /**
     * Draw a Vote (bubble)
     *
     * @param int $sprint Sprint [1-10]
     * @param int $vote Score [0-5]
     * @param int $num How many votes
     */
    protected function drawVote($sprint, $vote, $num)
    {
        $maxVotes = $this->_votes->getMaxOverall();
        $multiplier = $num * 2 / $maxVotes;

        $numSp = $this->_votes->getNbSurveys();

        $m = $this->_settings->grid->margin;
        $w = $this->_settings->chart->width;
        $h = $this->_settings->chart->height;

        $width = (int) (($w - $m) * .5 / $numSp) + $m;
        $height = (int) (($h - $m) / (self::VOTE_MAX + .5));

        $this->_formatterGrid->gradientEllipseAlpha(
            $this->_getAbs($sprint), $this->_getOrd($vote),
            $width * $multiplier, $height * $multiplier,
            $this->_settings->votes->inside_color, $this->_settings->votes->outside_color
        );

        $tc = $this->_settings->votes->text_color;
        $ts = $this->_settings->votes->text_size;

        $this->_formatterGrid->text($ts, $this->_getAbs($sprint)-$ts/2, $this->_getOrd($vote)-$ts, $num, $tc);
    }

    /**
     * Draw the sprint labels
     *
     * @param array $sprintNames Sprint names
     */
    protected function drawSprints(array $sprintNames)
    {
        $tc = $this->_settings->axis->sprints->text_color;
        $ts = $this->_settings->axis->sprints->text_size;
        $h  = $this->_settings->chart->height;

        $oneCharWidth  = ImageFontWidth($ts);
        $oneCharHeight = ImageFontHeight($ts);

        //- Sprints grid
        $nbSprints = min(count($sprintNames), $this->_votes->getNbSurveys());
        for ($sp = 1; $sp <= $nbSprints; ++$sp) {
            $this->_formatterGrid->text($ts, $this->_getAbs($sp)-$oneCharWidth*strlen($sprintNames[$sp])/2, $h-$oneCharHeight, $sprintNames[$sp], $tc);
        }
    }

    /**
     * Draw scale
     */
    protected function drawScale()
    {
        $tc = $this->_settings->axis->votes->text_color;
        $tcs = $this->_settings->axis->votes->shadow_text_color;
        $ts = $this->_settings->axis->votes->text_size;

        for ($v = 0; $v <= self::VOTE_MAX; ++$v) {
            $this->_formatterGrid->text($ts, 2, $this->_getOrd($v)-$ts, $v, $tc);
            $this->_formatterGrid->text($ts, 2+1, $this->_getOrd($v)-$ts+1, $v, $tcs);
        }
    }

    /**
     * Draw the average
     */
    public function drawAverage()
    {
        $averages = $this->_votes->getAverages();
        $prevAvg = 0;

        $cUp = $this->_settings->average->color_up;
        $cDown = $this->_settings->average->color_down;
//        $cUp = $this->_colorAllocateHex($this->_settings->average->color_up);
//        $cDown = $this->_colorAllocateHex($this->_settings->average->color_down);

        $t = $this->_settings->average->thickness;
        $pt = $this->_settings->average->pin_thickness;

        foreach ($averages as $sp => $avg) {
            if ($avg === null) {
                continue;
            }

            $c = ($prevAvg <= $avg) ? $cUp : $cDown;
            if ($sp > 1 && null !== $prevAvg && null !== $avg) {
                for ($i = 0; $i < $t; ++$i) {
                    $this->_formatterGrid->line(
                        $this->_getAbs($sp - 1), $this->_getOrd($prevAvg) + $i,
                        $this->_getAbs($sp), $this->_getOrd($avg) + $i,
                        $c
                    );
                }
            }

            if (null !== $avg) {
                $this->_formatterGrid->filledRectangle(
                    $this->_getAbs($sp) - $pt/2, $this->_getOrd($avg) - $pt/2,
                    $this->_getAbs($sp) + $pt/2, $this->_getOrd($avg) + $pt/2,
                    $c
                );
            }

            $prevAvg = $avg;
        }
    }

    /**
     * Draw the deviation
     */
    public function drawDeviation()
    {
        $deviations = $this->_votes->getDeviations();
        $trends = $this->_votes->getTrend();

        $c  = $this->_settings->trend->color;
        $cp = $this->_settings->trend->bg_color;
        $pt = $this->_settings->trend->pin_thickness;

        foreach ($trends as $sp => $trend) {
            if ($deviations[$sp] === null) {
                continue;
            }
            $this->_formatterGrid->filledRectangle(
                $this->_getAbs($sp) - $pt/2, $this->_getOrd($trend['a']) - $pt/2,
                $this->_getAbs($sp) + $pt/2, $this->_getOrd($trend['a']) + $pt/2,
                $c);

            if ($sp < count($trends) && $deviations[$sp + 1] !== null) {
                $points = [
                    [$this->_getAbs($sp), $this->_getOrd($trend['a'] + $deviations[$sp])],// x1, y1
                    [$this->_getAbs($sp + 1), $this->_getOrd($trends[$sp + 1]['a'] + $deviations[$sp + 1])],// x2, y2
                    [$this->_getAbs($sp + 1), $this->_getOrd($trends[$sp + 1]['a'] - $deviations[$sp + 1])],// x2, y2
                    [$this->_getAbs($sp), $this->_getOrd($trend['a'] - $deviations[$sp])],// x4, y4
                ];

                $this->_formatterGrid->filledPolygon($points, $cp);
            }
        }
    }

    /**
     * Draw the labels on axis
     *
     * @param array $sprintNames Sprint names
     */
    public function drawLabels(array $sprintNames)
    {
        $this->drawSprints($sprintNames);
        $this->drawScale();
    }

    /**
     * Draw the votes (bubbles)
     */
    public function drawVotes()
    {
        foreach ($this->_votes->getAggregatedPerSprint() as $sprint => $votes) {
            foreach ($votes as $happiness => $n) {
                $this->drawVote($sprint, $happiness, $n);
            }
        }
    }

}