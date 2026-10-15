<?php
/**
 * Class FormatterGrid
 *
 * @package Charts
 */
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

    /** @var string Content type */
    protected const CONTENT_TYPE = '';
    /** @var Settings Settings */
    protected $_settings;

    /**
     * Initialization
     *
     * @uses Votes
     */
    final public function init()
    {
        $this->_settings = Settings::getInstance();
        $this->_init();
    }

    /**
     * Initialization
     */
    abstract protected function _init(): void;

    /**
     * Get the Image
     *
     * @return false|string
     */
    abstract public function getImage();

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
     * Strategy on choosing the appropriate subclass of {@link self}
     *
     * @param \Teams\Entity $team
     *
     * @return FormatterGrid
     * @throws Runtime
     */
    final public static function strategy(\Teams\Entity $team)
    {
        switch (pathinfo($team->getChartFilename(), PATHINFO_EXTENSION)) {
            case 'png':
            case '':
                $formatterGrid = new GdGrid();
                break;
            case 'svg':
                $formatterGrid = new SvgGrid();
                break;
            default:
                throw new Runtime("Chart filename extension not supported: '{$team->getChartFilename()}'");
        }
        return $formatterGrid;
    }

    /**
     * Draw a gradient ellipse using alpha
     *
     * @param int $cx Center X
     * @param int $cy Center Y
     * @param int $w Width
     * @param int $h Height
     * @param int $ic Inner color
     * @param int $oc Outer color
     */
    abstract public function gradientEllipseAlpha($cx, $cy, $w, $h, int $ic, int $oc);

    /**
     * Draw a line
     *
     * @param int $x1
     * @param int $y1
     * @param int $x2
     * @param int $y2
     * @param int $color
     *
     * @return bool|null
     */
    abstract public function line(int $x1, int $y1, int $x2, int $y2, int $color): ?bool;

    /**
     * Draw a text
     *
     * @param int $font
     * @param int $x
     * @param int $y
     * @param string $string
     * @param int $color
     *
     * @return bool|null
     */
    abstract public function text(int $font, int $x, int $y, string $string, int $color): ?bool;

    /**
     * Draw a filled rectangle
     *
     * @param int $x1
     * @param int $y1
     * @param int $x2
     * @param int $y2
     * @param int $color
     *
     * @return bool|null
     */
    abstract public function filledRectangle(int $x1, int $y1, int $x2, int $y2, int $color): ?bool;

    /**
     * Draw a filled polygon
     *
     * @param array $points
     * @param int|null $color
     *
     * @return bool|null
     */
    abstract public function filledPolygon(array $points, ?int $color = null): ?bool;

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