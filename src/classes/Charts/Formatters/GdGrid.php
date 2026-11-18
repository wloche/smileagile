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
    private \GdImage $image;
    /** @var array<int, int> The colors allocated: RGBA => GD's color */
    private array $colorAllocatedHex = [];
    /** Content type */
    protected const string CONTENT_TYPE = 'image/png';

    /**
     * Initialization
     *
     * @throws Runtime
     */
    protected function prepare(): void
    {
        $image = @imagecreatetruecolor((int) $this->settings->chart->width, (int) $this->settings->chart->height);
        if ($image === false) {
            throw new Runtime('Cannot Initialize new GD image stream');
        }
        $this->image = $image;

        imagesavealpha($this->image, true);
        imageantialias($this->image, true);
        imagealphablending($this->image, true);
        $c = $this->colorAllocateHex($this->settings->chart->bg_color);
        imagefill($this->image, 0, 0, $c);
    }

    /** @inheritDoc */
    public function circle(int $cx, int $cy, int $radius, int $color, ?int $fill = null): void
    {
        imagefilledellipse($this->image, $cx, $cy, $radius * 2 + 1, $radius * 2 + 1, $this->colorAllocateHex($color));
        if ($fill !== null && $radius > 2) {
            imagefilledellipse($this->image, $cx, $cy, $radius * 2 - 3, $radius * 2 - 3, $this->colorAllocateHex($fill));
        }
    }

    /**
     * Get the PNG
     */
    public function getImage(): string
    {
        ob_start();
        imagepng($this->image);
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
    protected function colorAllocateHex(int $hex): int
    {
        if (isset($this->colorAllocatedHex[$hex])) {
            return $this->colorAllocatedHex[$hex];
        }

        //--- False only for a value out of 0-255 (0-127 for the alpha): not with these masks
        return $this->colorAllocatedHex[$hex] = (int) imagecolorallocatealpha($this->image,
            0xFF & ($hex >> 0x18),
            0xFF & ($hex >> 0x10),
            0xFF & ($hex >> 0x8),
            0x7F - ((0xFF & $hex) >> 1)
        );
    }

    /** @inheritDoc */
    public function line(int $x1, int $y1, int $x2, int $y2, int $color): void
    {
        imageline($this->image, $x1, $y1, $x2, $y2, $this->colorAllocateHex($color));
    }

    /** @inheritDoc */
    public function text(int $font, int $x, int $y, string $string, int $color): void
    {
        imagestring($this->image, $font, $x, $y, $string, $this->colorAllocateHex($color));
    }

    /** @inheritDoc */
    public function filledRectangle(int $x1, int $y1, int $x2, int $y2, int $color): void
    {
        imagefilledrectangle($this->image, $x1, $y1, $x2, $y2, $this->colorAllocateHex($color));
    }

    /** @inheritDoc */
    public function filledPolygon(array $points, int $color): void
    {
        //--- GD: the coordinates in a flat list, x1, y1, x2, y2...
        imagefilledpolygon($this->image, array_merge(...$points), $this->colorAllocateHex($color));
    }

}