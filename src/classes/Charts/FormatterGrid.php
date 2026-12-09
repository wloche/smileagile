<?php
/**
 * Class FormatterGrid
 *
 * @package Charts
 */

declare(strict_types=1);

namespace Charts;

use Charts\Formatters\GdGrid;
use Charts\Formatters\SvgGrid;
use Core\Exception\Runtime;
use Core\Settings;

/**
 * Class FormatterGrid
 *
 * @package Charts
 */
abstract class FormatterGrid
{

    /** Content type */
    protected const string CONTENT_TYPE = '';
    protected Settings $settings;

    /**
     * Initialization
     */
    final public function init(): void
    {
        $this->settings = Settings::getInstance();
        $this->prepare();
    }

    /**
     * Initialization
     */
    abstract protected function prepare(): void;

    /**
     * Get the Image: a PNG or an SVG
     */
    abstract public function getImage(): string;

    /**
     * Get @see CONTENT_TYPE
     * @return string
     * @throws Runtime
     */
    final public function getContentType(): string
    {
        if (!static::CONTENT_TYPE) {
            throw new Runtime(get_class($this) . '::CONTENT_TYPE must be defined');
        }
        return static::CONTENT_TYPE;
    }

    /**
     * Strategy on choosing the appropriate subclass of {@link self}: from the chart's file name (a team's, a department's)
     *
     * @param string|null $filename Its extension: png or svg
     *
     * @return FormatterGrid
     * @throws Runtime
     */
    final public static function strategy(?string $filename): FormatterGrid
    {
        //--- No file name: a PNG
        switch (pathinfo((string) $filename, PATHINFO_EXTENSION)) {
            case 'png':
            case '':
                $formatterGrid = new GdGrid();
                break;
            case 'svg':
                $formatterGrid = new SvgGrid();
                break;
            default:
                throw new Runtime("Chart filename extension not supported: '$filename'");
        }
        return $formatterGrid;
    }

    /**
     * Draw a line
     *
     * @param int $x1
     * @param int $y1
     * @param int $x2
     * @param int $y2
     * @param int $color
     */
    abstract public function line(int $x1, int $y1, int $x2, int $y2, int $color): void;

    /**
     * Draw a text
     *
     * @param int $font
     * @param int $x
     * @param int $y
     * @param string $string
     * @param int $color
     */
    abstract public function text(int $font, int $x, int $y, string $string, int $color): void;

    /**
     * Draw a filled rectangle
     *
     * @param int $x1
     * @param int $y1
     * @param int $x2
     * @param int $y2
     * @param int $color
     */
    abstract public function filledRectangle(int $x1, int $y1, int $x2, int $y2, int $color): void;

    /**
     * Draw a filled polygon
     *
     * @param array<int, array{int, int}> $points [x, y] each
     * @param int $color
     */
    abstract public function filledPolygon(array $points, int $color): void;

    /**
     * A circle: filled, or its outline (2 pixels) filled with another color
     *
     * @param int $cx
     * @param int $cy
     * @param int $radius
     * @param int $color The fill, or the outline's
     * @param int|null $fill The inside of an outline, null: a filled circle
     */
    abstract public function circle(int $cx, int $cy, int $radius, int $color, ?int $fill = null): void;

}