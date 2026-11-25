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
use SVG\Nodes\Structures\SVGStyle;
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
    private SVG $image;
    private SVGDocumentFragment $doc;

    /** Content type */
    protected const string CONTENT_TYPE = 'image/svg+xml';

    /**
     * Initialization
     */
    protected function prepare(): void
    {
        $width = (int) $this->settings->chart->width;
        $height = (int) $this->settings->chart->height;
        $this->image = new SVG($width, $height);
        $this->doc = $this->image->getDocument();

        //--- Scales to its container, its proportions kept: its size, for an image without one (an <img> alone, an
        //--- editor); opened alone, the window's width (its style), at the top
        $this->doc->setAttribute('viewBox', "0 0 $width $height");
        $this->doc->setAttribute('preserveAspectRatio', 'xMidYMin meet');
        $this->doc->addChild(new SVGStyle(':root { width: 100%; height: 100%; }'));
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
        $this->doc->addChild($circle);
    }

    /**
     * Get the SVG
     */
    public function getImage(): string
    {
        return (string) $this->image;
    }

    /** @inheritDoc */
    public function line(int $x1, int $y1, int $x2, int $y2, int $color): void
    {
        $line = new SVGLine($x1, $y1, $x2, $y2);
        $line->setStyle('stroke', sprintf("#%'.08x", $color));
        $this->doc->addChild($line);
    }

    /** @inheritDoc */
    public function text(int $font, int $x, int $y, string $string, int $color): void
    {
        //--- As GD's built-in fonts: the font 2 (small) or 3 (large, bold), y at the top of the text (SVG: the baseline)
        $size = ($font === 2)
              ? 11
              : 13;

        $this->doc->addChild(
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
        $this->doc->addChild($square);
    }

    /** @inheritDoc */
    public function filledPolygon(array $points, int $color): void
    {
        $poly = (new SVGPolyline($points))
            ->setStyle('stroke', sprintf("#%'.08x", $color))
            ->setStyle('fill', sprintf("#%'.08x", $color))
            ->setStyle('stroke-width', 1);

        $this->doc->addChild($poly);
    }

}