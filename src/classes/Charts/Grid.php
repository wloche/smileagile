<?php
/**
 * Class Grid
 *
 * @package Core
 */

namespace Charts;

use \Core\Settings;

/**
 * Class Grid
 *
 * @uses Votes
 * @uses Settings
 *
 * @package Core
 */
class Grid
{
    /** @var \Votes\Votes Votes */
    private $_votes;

    /** @var Settings Settings */
    private $_settings;
    /** @var resource Image */
    private $_image;
    /** @var array Hash map on allocated colors */
    private $_colorAllocatedHex = [];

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
    public function __construct(Settings $settings, \Votes\Votes $votes)
    {
        $this->_settings = $settings;
        $this->_votes    = $votes;
        $this->_init();
    }

    /**
     * Destructor
     */
    public function __destruct()
    {
        imagedestroy($this->_image);
    }

    /**
     * Initialization
     *
     * @uses Votes
     */
    private function _init()
    {
        $this->_image = @imagecreatetruecolor($this->_settings->chart->width, $this->_settings->chart->height);
//        $this->_image = @imagecreatetruecolor($this->_settings->chart->width * 2, $this->_settings->chart->height * 2);

        if (false === $this->_image) {
            throw new \http\Exception\RuntimeException('Cannot Initialize new GD image stream');
        }

        imagesavealpha($this->_image, true);
        imageantialias($this->_image, true);
        $c = $this->_colorAllocateHex($this->_settings->chart->bg_color);
        imagefill($this->_image, 0, 0, $c);

        $this->_axis();
    }

    /**
     * Get the PNG
     *
     * @return false|string
     */
    public function getImage()
    {
        ob_start();
        imagepng($this->_image);
        $s = ob_get_contents();
        ob_end_clean();

        //https://www.php.net/manual/en/function.imagecopyresized.php
//        $w = $this->_settings->chart->width;
//        $h = $this->_settings->chart->height;
//
//        $destImage = imagecreatetruecolor($w, $h);
//        imagecopyresampled($destImage, $this->_image,0,0,0,0,
//            $w, $h, $w * 2, $h * 2);
//
//        ob_start();
//        imagepng($destImage);
//        $s = ob_get_contents();
//        ob_end_clean();
//
//        imagedestroy($destImage);

        return $s;
    }

    /**
     * Draw the axis
     */
    private function _axis()
    {
        //--- Axis
        $c = $this->_colorAllocateHex($this->_settings->axis->color);

        $m = $this->_settings->grid->margin;
        $w = $this->_settings->chart->width;
        $h = $this->_settings->chart->height;
        $t = $this->_settings->axis->thickness;
        $ah = $this->_settings->axis->arrow_height;
        $aw = $this->_settings->axis->arrow_width;

        //- Votes axis
        imagefilledrectangle($this->_image, $m-$t/2, $ah, $m+$t/2, $h-$m, $c);
        //- Sprints axis
        imagefilledrectangle($this->_image, $m, $h-$m-$t/2, $w-$ah, $h-$m+$t/2, $c);

        //--- Grid
        $ep = $this->_settings->grid->extra_pixels;
        $c = $this->_colorAllocateHex($this->_settings->grid->color);

        //- Sprints grid
        for ($sp = 1; $sp <= $this->_settings->sprints->num; ++$sp) {
            imageline($this->_image, $this->_getAbs($sp), 0, $this->_getAbs($sp), $h-$m + $ep, $c);
        }

        //- Votes grid
        for ($v = 1; $v <= self::VOTE_MAX; ++$v) {
            imageline($this->_image, $m - $ep, $this->_getOrd($v), $w, $this->_getOrd($v), $c);
        }

        //--- Arrows

        //- Sprint arrow
        $x0 = $w-1;
        $y0 = $h-$m;

        $points = [
            $x0-$ah, $y0-$aw, // x1, y1
            $x0,     $y0,     // x2, y2
            $x0-$ah, $y0+$aw, // x3, y3
        ];
        imagefilledpolygon($this->_image, $points, 3, $c);

        //- Votes arrow
        $x0 = $m;
        $y0 = 0;

        $points = [
            $x0-$aw, $y0+$ah, // x1, y1
            $x0,     $y0,     // x2, y2
            $x0+$aw, $y0+$ah, // x3, y3
        ];
        imagefilledpolygon($this->_image, $points, 3, $c);
    }

    /**
     * Get X based on the sprint
     *
     * @param int $sprint 1-10
     *
     * @return int
     */
    private function _getAbs($sprint): int
    {
        $numSp = $this->_settings->sprints->num;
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
    private function _getOrd($vote)
    {
//        if ($vote > self::VOTE_MAX || $vote < 0) {
//            throw new OutOfBoundsException('Vote must be between 0 and ' . self::VOTE_MAX);
//        }

        $m = $this->_settings->grid->margin;
        $h = $this->_settings->chart->height;

        return $h - $m - (int) (($h - $m) * $vote / (self::VOTE_MAX + .5));
    }

    /**
     * Allocate a color
     *
     * @param $hex RGB + Alpha (00-7f)
     *
     * @return false|int
     */
    private function _colorAllocateHex($hex)
    {
        $s = dechex($hex);

        if (isset($this->_colorAllocatedHex[$s])) {
            return $this->_colorAllocatedHex[$s];
        }

        return $this->_colorAllocatedHex[$s] = imagecolorallocatealpha($this->_image,
            0xFF & ($hex >> 0x18),
            0xFF & ($hex >> 0x10),
            0xFF & ($hex >> 0x8),
            0x7F & $hex
        );
    }

    /**
     * Draw a gradient ellipse using alpha
     *
     * @param int $cx Center X
     * @param int $cy Center Y
     * @param int $w Width
     * @param int $h Height
     * @param int $ic Internal color
     * @param int $oc Outer color
     */
    private function _gradientEllipseAlpha($cx, $cy, $w, $h, $ic, $oc)
    {
        $w = abs($w);
        $h = abs($h);

        $oc = array(0xFF & ($oc >> 0x18), 0xFF & ($oc >> 0x10), 0xFF & ($oc >> 0x8), 0xFF & $oc);
        $ic = array(0xFF & ($ic >> 0x18), 0xFF & ($ic >> 0x10), 0xFF & ($ic >> 0x8), 0xFF & $ic);

        $c0 = ($oc[0] - $ic[0]) / $w;
        $c1 = ($oc[1] - $ic[1]) / $w;
        $c2 = ($oc[2] - $ic[2]) / $w;
        $c3 = ($oc[3] - $ic[3]) / $w;

        $i = 0;
        $j = 0;
        $is = ($w<$h)?($w/$h):1;
        $js = ($h<$w)?($h/$w):1;
        while(1){
            $r = $oc[0] - floor($i * $c0);
            $g = $oc[1] - floor($i * $c1);
            $b = $oc[2] - floor($i * $c2);
            $a = $oc[3] - floor($i * $c3);

            $c = $this->_colorAllocateHex($r << 0x18 | $g << 0x10 | $b << 0x8 | $a);
            imagefilledellipse($this->_image, $cx, $cy, $w-$i, $h-$j, $c);
            if($i < $w){
                $i += $is;
            }
            if($j < $h){
                $j += $js;
            }
            if($i >= $w && $j >= $h){
                break;
            }
        }
    }

    /**
     * Draw a Vote (bubble)
     *
     * @param int $sprint Sprint [1-10]
     * @param int $vote Score [0-5]
     * @param int $num How many votes
     */
    private function drawVote($sprint, $vote, $num)
    {
        $maxVotes = $this->_votes->getMaxOverall();
        $multiplier = $num * 2 / $maxVotes;

        $numSp = $this->_settings->sprints->num;

        $m = $this->_settings->grid->margin;
        $w = $this->_settings->chart->width;
        $h = $this->_settings->chart->height;

        $width = (int) (($w - $m) * .5 / $numSp) + $m;
        $height = (int) (($h - $m) / (self::VOTE_MAX + .5));

        $this->_gradientEllipseAlpha(//_gradientEllipse(
            $this->_getAbs($sprint), $this->_getOrd($vote),
            $width * $multiplier, $height * $multiplier,
            $this->_settings->votes->inside_color, $this->_settings->votes->outside_color
        );

        $tc = $this->_colorAllocateHex($this->_settings->votes->text_color);
        $ts = $this->_settings->votes->text_size;

        imagestring($this->_image, $ts, $this->_getAbs($sprint)-$ts/2, $this->_getOrd($vote)-$ts, $num, $tc);
    }

    /**
     * Draw the sprint labels
     *
     * @param array $sprintNames Sprint names
     */
    private function drawSprints(array $sprintNames)
    {
        $tc = $this->_colorAllocateHex($this->_settings->axis->sprints->text_color);
        $ts = $this->_settings->axis->sprints->text_size;
        $h  = $this->_settings->chart->height;

        $oneCharWidth  = ImageFontWidth($ts);
        $oneCharHeight = ImageFontHeight($ts);

        //- Sprints grid
        $nbSprints = min(count($sprintNames), $this->_settings->sprints->num);
        for ($sp = 1; $sp <= $nbSprints; ++$sp) {
            imagestring($this->_image, $ts, $this->_getAbs($sp)-$oneCharWidth*strlen($sprintNames[$sp])/2, $h-$oneCharHeight, $sprintNames[$sp], $tc);
        }
    }

    /**
     * Draw scale
     */
    private function drawScale()
    {
        $tc = $this->_colorAllocateHex($this->_settings->axis->votes->text_color);
        $tcs = $this->_colorAllocateHex($this->_settings->axis->votes->shadow_text_color);
        $ts = $this->_settings->axis->votes->text_size;

        for ($v = 0; $v <= self::VOTE_MAX; ++$v) {
            imagestring($this->_image, $ts, 2, $this->_getOrd($v)-$ts, $v, $tc);
            imagestring($this->_image, $ts, 2+1, $this->_getOrd($v)-$ts+1, $v, $tcs);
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

    /**
     * Draw the average
     */
    public function drawAverage()
    {
        $averages = $this->_votes->getAverages();
        $prevAvg = 0;

        $cUp = $this->_colorAllocateHex($this->_settings->average->color_up);
        $cDown = $this->_colorAllocateHex($this->_settings->average->color_down);

        $t = $this->_settings->average->thickness;
        $pt = $this->_settings->average->pin_thickness;

        foreach ($averages as $sp => $avg) {
            if ($avg === null) {
                continue;
            }

            $c = ($prevAvg <= $avg) ? $cUp : $cDown;
            if ($sp > 1 && null !== $prevAvg && null !== $avg) {
                for ($i = 0; $i < $t; ++$i) {
                    imageline(
                        $this->_image,
                        $this->_getAbs($sp - 1), $this->_getOrd($prevAvg) + $i,
                        $this->_getAbs($sp), $this->_getOrd($avg) + $i,
                        $c);
                }
            }

            if (null !== $avg) {
                imagefilledrectangle(
                    $this->_image,
                    $this->_getAbs($sp) - $pt/2, $this->_getOrd($avg) - $pt/2,
                    $this->_getAbs($sp) + $pt/2, $this->_getOrd($avg) + $pt/2,
                    $c);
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

        $c = $this->_colorAllocateHex($this->_settings->trend->color);
        $cp = $this->_colorAllocateHex($this->_settings->trend->bg_color);
        $pt = $this->_settings->trend->pin_thickness;

        foreach ($trends as $sp => $trend) {
            if ($deviations[$sp] === null) {
                continue;
            }
            imagefilledrectangle(
                $this->_image,
                $this->_getAbs($sp) - $pt/2, $this->_getOrd($trend['a']) - $pt/2,
                $this->_getAbs($sp) + $pt/2, $this->_getOrd($trend['a']) + $pt/2,
                $c);

            if ($sp < count($trends) && $deviations[$sp + 1] !== null) {
                $points = [
                    $this->_getAbs($sp), $this->_getOrd($trend['a'] + $deviations[$sp]),// x1, y1
                    $this->_getAbs($sp + 1), $this->_getOrd($trends[$sp + 1]['a'] + $deviations[$sp + 1]),// x2, y2
                    $this->_getAbs($sp + 1), $this->_getOrd($trends[$sp + 1]['a'] - $deviations[$sp + 1]),// x2, y2
                    $this->_getAbs($sp), $this->_getOrd($trend['a'] - $deviations[$sp]),// x4, y4
                ];

                imagefilledpolygon($this->_image, $points, 4, $cp);
            }
        }
    }

}