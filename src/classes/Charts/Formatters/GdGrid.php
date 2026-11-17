<?php
/**
 * Class GdGrid
 *
 * @package Charts\Formatters
 */

declare(strict_types=1);

namespace Charts\Formatters;

use Core\Exception\Runtime;
use \Core\Settings;
use \Charts\FormatterGrid;

/**
 * Class GdGrid
 *
 * @uses Settings
 *
 * @package Charts\Formatters
 */
class GdGrid extends FormatterGrid
{
    private \GdImage $_image;
    /** @var array<int, int> The colors allocated: RGBA => GD's color */
    private array $_colorAllocatedHex = [];
    /** @var string Content type */
    protected const CONTENT_TYPE = 'image/png';

    /**
     * Initialization
     *
     * @throws Runtime
     */
    protected function _init(): void
    {
        $image = @imagecreatetruecolor((int) $this->_settings->chart->width, (int) $this->_settings->chart->height);
        if ($image === false) {
            throw new Runtime('Cannot Initialize new GD image stream');
        }
        $this->_image = $image;

        imagesavealpha($this->_image, true);
        imageantialias($this->_image, true);
        imagealphablending($this->_image, true);
        $c = $this->_colorAllocateHex($this->_settings->chart->bg_color);
        imagefill($this->_image, 0, 0, $c);
    }

    /** @inheritDoc */
    public function circle(int $cx, int $cy, int $radius, int $color, ?int $fill = null): void
    {
        imagefilledellipse($this->_image, $cx, $cy, $radius * 2 + 1, $radius * 2 + 1, $this->_colorAllocateHex($color));
        if ($fill !== null && $radius > 2) {
            imagefilledellipse($this->_image, $cx, $cy, $radius * 2 - 3, $radius * 2 - 3, $this->_colorAllocateHex($fill));
        }
    }

    /**
     * Get the PNG
     */
    public function getImage(): string
    {
        ob_start();
        imagepng($this->_image);
        return (string) ob_get_clean();
    }

    /**
     * Allocate a color
     *
     * @param int $hex RGB + Alpha (00-7f)
     *                    An alpha value between 0 and 127. 0 indicates completely opaque while 127 indicates completely transparent
     *
     * @return int GD's color
     */
    protected function _colorAllocateHex(int $hex): int
    {
        if (isset($this->_colorAllocatedHex[$hex])) {
            return $this->_colorAllocatedHex[$hex];
        }

        //--- False only for a value out of 0-255 (0-127 for the alpha): not with these masks
        return $this->_colorAllocatedHex[$hex] = (int) imagecolorallocatealpha($this->_image,
            0xFF & ($hex >> 0x18),
            0xFF & ($hex >> 0x10),
            0xFF & ($hex >> 0x8),
            0x7F - ((0xFF & $hex) >> 1)
        );
    }

    /** @inheritDoc */
    public function line(int $x1, int $y1, int $x2, int $y2, int $color): void
    {
        imageline($this->_image, $x1, $y1, $x2, $y2, $this->_colorAllocateHex($color));
    }

    /** @inheritDoc */
    public function text(int $font, int $x, int $y, string $string, int $color): void
    {
        imagestring($this->_image, $font, $x, $y, $string, $this->_colorAllocateHex($color));
    }

    /** @inheritDoc */
    public function filledRectangle(int $x1, int $y1, int $x2, int $y2, int $color): void
    {
        imagefilledrectangle($this->_image, $x1, $y1, $x2, $y2, $this->_colorAllocateHex($color));
    }

    /** @inheritDoc */
    public function filledPolygon(array $points, int $color): void
    {
        //--- GD: the coordinates in a flat list, x1, y1, x2, y2...
        imagefilledpolygon($this->_image, array_merge(...$points), $this->_colorAllocateHex($color));
    }

}