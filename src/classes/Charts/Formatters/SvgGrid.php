<?php
/**
 * Class SvgGrid
 *
 * @package Charts\Formatters
 */

declare(strict_types=1);

namespace Charts\Formatters;

use \Core\Settings;
use \Charts\FormatterGrid;

use SVG\Nodes\Shapes\SVGEllipse;
use SVG\Nodes\Shapes\SVGLine;
use SVG\Nodes\Shapes\SVGPolyline;
use SVG\Nodes\Shapes\SVGRect;
use SVG\Nodes\Structures\SVGDocumentFragment;
use SVG\Nodes\Texts\SVGText;
use SVG\SVG;

/**
 * Class SvgGrid
 *
 * @uses Settings
 *
 * @package Charts\Formatters
 */
class SvgGrid extends FormatterGrid
{
    private SVG $_image;
    private SVGDocumentFragment $_doc;

    /** @var string Content type */
    protected const CONTENT_TYPE = 'image/svg+xml';

    /**
     * Initialization
     */
    protected function _init(): void
    {
        $this->_image = new SVG((int) $this->_settings->chart->width, (int) $this->_settings->chart->height);
        $this->_doc = $this->_image->getDocument();
    }

    /** @inheritDoc */
    public function circle(int $cx, int $cy, int $radius, int $color, ?int $fill = null): void
    {
        //--- An outline: its stroke (2 pixels) centered on the radius, inside the same size as a filled one
        $r = $fill === null ? $radius : $radius - 1;
        $circle = new SVGEllipse($cx, $cy, $r, $r);
        if ($fill === null) {
            $circle->setStyle('fill', sprintf("#%'.08x", $color));
        } else {
            $circle->setStyle('fill', sprintf("#%'.08x", $fill))
                ->setStyle('stroke', sprintf("#%'.08x", $color))
                ->setStyle('stroke-width', 2);
        }
        $this->_doc->addChild($circle);
    }

    /**
     * Get the SVG
     */
    public function getImage(): string
    {
        return (string) $this->_image;
    }

    /** @inheritDoc */
    public function line(int $x1, int $y1, int $x2, int $y2, int $color): void
    {
        $line = new SVGLine($x1, $y1, $x2, $y2);
        $line->setStyle('stroke', sprintf("#%'.08x", $color));
        $this->_doc->addChild($line);
    }

    /** @inheritDoc */
    public function text(int $font, int $x, int $y, string $string, int $color): void
    {
        //--- As GD's built-in fonts: the font 2 (small) or 3 (large, bold), y at the top of the text (SVG: the baseline)
        $size = ($font === 2)
              ? 11
              : 13;

        $this->_doc->addChild(
            (new SVGText($string, $x, $y + (int) round($size * .9)))
            ->setFontFamily('Arial, Helvetica, sans-serif')
            ->setFontSize($size . 'px')
            ->setStyle('font-weight', $font === 2 ? 'normal' : 'bold')
            ->setStyle('fill', sprintf("#%'.08x", $color))
        );
    }

    /** @inheritDoc */
    public function filledRectangle(int $x1, int $y1, int $x2, int $y2, int $color): void
    {
        $square = new SVGRect($x1, $y1, $x2-$x1, $y2-$y1);
        $square->setStyle('fill', sprintf("#%'.08x", $color));
        $this->_doc->addChild($square);
    }

    /** @inheritDoc */
    public function filledPolygon(array $points, int $color): void
    {
        $poly = (new SVGPolyline($points))
            ->setStyle('stroke', sprintf("#%'.08x", $color))
            ->setStyle('fill', sprintf("#%'.08x", $color))
            ->setStyle('stroke-width', 1);

        $this->_doc->addChild($poly);
    }

}