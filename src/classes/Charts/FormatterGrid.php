<?php
namespace Charts;

use Core\Exception\Runtime;
use Core\Settings;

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

    abstract protected function _init();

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
     * Draw a gradient ellipse using alpha
     *
     * @param int $cx Center X
     * @param int $cy Center Y
     * @param int $w Width
     * @param int $h Height
     * @param string $ic Inner color
     * @param string $oc Outer color
     */
    abstract public function gradientEllipseAlpha($cx, $cy, $w, $h, int $ic, int $oc);

    abstract public function line(int $x1, int $y1, int $x2, int $y2, int $color): ?bool;
    abstract public function text(int $font, int $x, int $y, string $string, int $color): ?bool;
    abstract public function filledRectangle(int $x1, int $y1, int $x2, int $y2, int $color): ?bool;
    abstract public function filledPolygon(array $points, ?int $color = null): ?bool;

}