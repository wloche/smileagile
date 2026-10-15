<?php
/**
 * Class SvgGrid
 *
 * @package Charts\Formatters
 */

namespace Charts\Formatters;

use Core\Exception\Runtime;
use \Core\Settings;
use \Charts\FormatterGrid;

use SVG\Nodes\Presentation\SVGRadialGradient;
use SVG\Nodes\Presentation\SVGStop;
use SVG\Nodes\Shapes\SVGEllipse;
use SVG\Nodes\Shapes\SVGLine;
use SVG\Nodes\Shapes\SVGPolyline;
use SVG\Nodes\Shapes\SVGRect;
use SVG\Nodes\Structures\SVGDefs;
use SVG\Nodes\Texts\SVGText;
use SVG\SVG;

/**
 * Class SvgGrid
 *
 * @uses Votes
 * @uses Settings
 *
 * @package Charts\Formatters
 */
class SvgGrid extends FormatterGrid
{
    /** @var resource SVG */
    private $_image;
    /** @var \SVG\Nodes\Structures\SVGDocumentFragment */
    private $_doc;
    /** @var array Definitions */
    private $_defs = [];

    /** @var string Content type */
    protected const CONTENT_TYPE = 'image/svg+xml';

    /**
     * Initialization
     *
     * @uses Votes
     */
    protected function _init(): void
    {
        $this->_image = new SVG($this->_settings->chart->width, $this->_settings->chart->height);
        
        if (!$this->_image) {
            throw new Runtime('Cannot Initialize new SVG image');
        }

        $this->_doc = $this->_image->getDocument();;
    }

    /**
     * Get the SVG
     *
     * @return false|string
     * @throws Runtime
     */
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

    public function getImage()
    {
        $this->addDefs();
        return (string) $this->_image;
    }

    /**
     * Add SVG Definitions
     *
     * Example: <defs xmlns="http://www.w3.org/2000/svg">
     *            <radialGradient xmlns="http://www.w3.org/2000/svg" id="myGradient">
     *              <stop offset="10%" stop-color="#6464c86f"/>
     *              <stop offset="95%" stop-color="#6464c86f"/>
     *            </radialGradient>
     *          </defs>
     *
     * @throws Runtime
     */
    private function addDefs()
    {
        $defs = new SVGDefs();

        foreach ($this->_defs as $key => $list) {
            if (!in_array($key, ['radialGradient'])) {
                throw new Runtime("$key is not supported");
            }

            foreach ($list as $item) {
                $defs->addChild($item);
            }
        }

        $this->_doc->addChild($defs);
    }

    /**
     * Get the Gradient ID
     *
     * @param int $ic Inner color
     * @param int $oc Outer color
     *
     * @return string
     */
    private function getGradientId(int $ic, int $oc): string
    {
        static $n = 0;
        if (!array_key_exists('radialGradient', $this->_defs)) {
            $this->_defs['radialGradient'] = [];
        }

        if (isset($this->_defs['radialGradient']["$ic-$oc"])) {
            return ($this->_defs['radialGradient']["$ic-$oc"])->getAttribute('id');
        }

        $gradient = (new SVGRadialGradient())
            ->setAttribute('id', 'range_' . ++$n);
        $innerStop = (new SVGStop())
            ->setAttribute('offset', '10%')
            ->setAttribute('stop-color', sprintf("#%'.08x", $ic));
        $outerStop = (new SVGStop())
            ->setAttribute('offset', '95%')
            ->setAttribute('stop-color', sprintf("#%'.08x", $oc));
        $gradient
            ->addChild($innerStop)
            ->addChild($outerStop);
        $this->_defs['radialGradient']["$ic-$oc"] = $gradient;

        return 'range_' . $n;
    }

    /**
     * @inheritDoc
     * Example: <ellipse xmlns="http://www.w3.org/2000/svg" cx="68" cy="116" rx="45.333333333333" ry="51.333333333333" fill="url('#myGradient')">
     *          </ellipse>
     */
    public function gradientEllipseAlpha($cx, $cy, $w, $h, int $ic, int $oc): ?bool
    {
        $gradientId = $this->getGradientId($ic, $oc);
        $ellipse = (new SVGEllipse($cx, $cy, $w/2, $h/2))
            ->setStyle('fill', "url('#$gradientId')");

        $this->_doc->addChild($ellipse);
        return true;
    }

    /** @inheritDoc */
    public function line(int $x1, int $y1, int $x2, int $y2, int $color): ?bool
    {
        $line = new SVGLine($x1, $y1, $x2, $y2);
        $line->setStyle('stroke', sprintf("#%'.08x", $color));
        $this->_doc->addChild($line);
        return true;
    }

    /** @inheritDoc */
    public function text(int $font, int $x, int $y, string $string, int $color): ?bool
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

        return false;
    }

    /** @inheritDoc */
    public function filledRectangle(int $x1, int $y1, int $x2, int $y2, int $color): ?bool
    {
        $square = new SVGRect($x1, $y1, $x2-$x1, $y2-$y1);
        $square->setStyle('fill', sprintf("#%'.08x", $color));
        $this->_doc->addChild($square);
        return true;
    }

    /** @inheritDoc */
    public function filledPolygon(array $points, ?int $color = null): ?bool
    {
        $poly = (new SVGPolyline($points))
            ->setStyle('stroke', sprintf("#%'.08x", $color))
            ->setStyle('fill', sprintf("#%'.08x", $color))
            ->setStyle('stroke-width', 1);

        $this->_doc->addChild($poly);
        return true;
    }

}