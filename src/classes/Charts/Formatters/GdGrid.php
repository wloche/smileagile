<?php
/**
 * Class GdGrid
 *
 * @package Charts\Formatters
 */

namespace Charts\Formatters;

use Core\Exception\Runtime;
use \Core\Settings;
use \Charts\FormatterGrid;

/**
 * Class GdGrid
 *
 * @uses Votes
 * @uses Settings
 *
 * @package Charts\Formatters
 */
class GdGrid extends FormatterGrid
{
    /** @var resource Image */
    private $_image;
    /** @var array Hash map on allocated colors */
    private $_colorAllocatedHex = [];
    /** @var string Content type */
    protected const CONTENT_TYPE = 'image/png';

    /**
     * Initialization
     *
     * @uses Votes
     * @throws Runtime
     */
    protected function _init()
    {
        $this->_image = @imagecreatetruecolor($this->_settings->chart->width, $this->_settings->chart->height);

        if (false === $this->_image) {
            throw new Runtime('Cannot Initialize new GD image stream');
        }

        imagesavealpha($this->_image, true);
        imageantialias($this->_image, true);
        imagealphablending($this->_image, true);
        $c = $this->_colorAllocateHex($this->_settings->chart->bg_color);
        imagefill($this->_image, 0, 0, $c);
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
        return $s;
    }

    /**
     * Allocate a color
     *
     * @param string $hex RGB + Alpha (00-7f)
     *                    An alpha value between 0 and 127. 0 indicates completely opaque while 127 indicates completely transparent
     *
     * @return false|int
     */
    protected function _colorAllocateHex($hex)
    {
        $s = dechex($hex);

        if (isset($this->_colorAllocatedHex[$s])) {
            return $this->_colorAllocatedHex[$s];
        }

        return $this->_colorAllocatedHex[$s] = imagecolorallocatealpha($this->_image,
            0xFF & ($hex >> 0x18),
            0xFF & ($hex >> 0x10),
            0xFF & ($hex >> 0x8),
            0x7F - ((0xFF & $hex)/2)
        );
    }

    /**
     * Draw a gradient ellipse using alpha
     *
     * @param int $cx Center X
     * @param int $cy Center Y
     * @param int $w Width
     * @param int $h Height
     * @param string $ic Inners color
     * @param string $oc Outer color
     */
    public function gradientEllipseAlpha($cx, $cy, $w, $h, int $ic, int $oc)
    {
        $ics = dechex($ic);
        $ocs = dechex($oc);
        trigger_error("gradientEllipseAlpha($cx, $cy, $w, $h, $ics, $ocs)", E_USER_NOTICE);

        $ic = (int) $this->_colorAllocateHex($ic);
        $oc = (int) $this->_colorAllocateHex($oc);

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
        while (1) {
            $r = $oc[0] - floor($i * $c0);
            $g = $oc[1] - floor($i * $c1);
            $b = $oc[2] - floor($i * $c2);
            $a = $oc[3] - floor($i * $c3);

            $c = $this->_colorAllocateHex($r << 0x18 | $g << 0x10 | $b << 0x8 | $a);
            imagefilledellipse($this->_image, $cx, $cy, $w-$i, $h-$j, $c);
            if ($i < $w) {
                $i += $is;
            }
            if ($j < $h) {
                $j += $js;
            }
            if ($i >= $w && $j >= $h) {
                break;
            }
        }
    }

    public function line(int $x1, int $y1, int $x2, int $y2, int $color): bool
    {
        $c = $this->_colorAllocateHex($color);
        return imageline($this->_image, $x1, $y1, $x2, $y2, $c);
    }
    public function text(int $font, int $x, int $y, string $string, int $color): bool
    {
        $c = $this->_colorAllocateHex($color);
        $s = dechex($color);
        trigger_error("imagestring($font, $x, $y, $string, $s/$c)", E_USER_NOTICE);
        return imagestring($this->_image, $font, $x, $y, $string, $c);
    }
    public function filledRectangle(int $x1, int $y1, int $x2, int $y2, int $color): bool
    {
        $c = $this->_colorAllocateHex($color);
        return imagefilledrectangle($this->_image, $x1, $y1, $x2, $y2, $c);
    }
    public function filledPolygon(array $points, ?int $color = null): ?bool
    {
        $c = $this->_colorAllocateHex($color);

        $gdPoints = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveArrayIterator($points));
        foreach($it as $v) {
            $gdPoints[] = $v;
        }

        return imagefilledpolygon($this->_image, $gdPoints, count($points), $c);
    }

}