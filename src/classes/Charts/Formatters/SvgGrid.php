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
use SVG\Nodes\Structures\SVGFont;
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
    protected function _init()
    {
        $this->_image = new SVG($this->_settings->chart->width, $this->_settings->chart->height);
        
        if (!$this->_image) {
            throw new Runtime('Cannot Initialize new SVG image');
        }

        $this->_doc = $this->_image->getDocument();;
    }

    /**
     * Get the PNG
     *
     * @return false|string
     */
    public function getImage()
    {
        $this->addDefs();
        return (string) $this->_image;
    }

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

        /*
        <defs xmlns="http://www.w3.org/2000/svg">
          <radialGradient xmlns="http://www.w3.org/2000/svg" id="myGradient">
             <stop offset="10%" stop-color="#6464c86f"/>
             <stop offset="95%" stop-color="#6464c86f"/>
          </radialGradient>
        </defs>
         */
    }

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
            ->setAttribute('stop-color', '#' . dechex($ic));
        $outerStop = (new SVGStop())
            ->setAttribute('offset', '95%')
            ->setAttribute('stop-color', '#' . dechex($oc));
        $gradient
            ->addChild($innerStop)
            ->addChild($outerStop);
        $this->_defs['radialGradient']["$ic-$oc"] = $gradient;

        return 'range_' . $n;

/*
<defs xmlns="http://www.w3.org/2000/svg">
  <radialGradient xmlns="http://www.w3.org/2000/svg" id="myGradient">
     <stop offset="10%" stop-color="#6464c86f"/>
     <stop offset="95%" stop-color="#6464c86f"/>
  </radialGradient>
</defs>
 */

    }

    public function gradientEllipseAlpha($cx, $cy, $w, $h, int $ic, int $oc): ?bool
    {

        /*

        <ellipse xmlns="http://www.w3.org/2000/svg" cx="68" cy="116" rx="45.333333333333" ry="51.333333333333" fill="url('#myGradient')">
</ellipse>
         */

        $gradientId = $this->getGradientId($ic, $oc);
        $ellipse = (new SVGEllipse($cx, $cy, $w/2, $h/2))
            ->setStyle('fill', "url('#$gradientId')");

//
//        $ellipse = (new SVGEllipse($cx, $cy, $w/2, $h/2))
//            ->setStyle('fill', 'none')
//            ->setStyle('stroke', '#' . dechex($ic))
//            ->setStyle('stroke-width', '2px');
//
//        $gradient = (new SVGRadialGradient());
//        $innerStop = (new SVGStop())
//            ->setAttribute('offset', '10%')
//            ->setAttribute('stop-color', '#' . dechex($ic));
//        $outerStop = (new SVGStop())
//            ->setAttribute('offset', '95%')
//            ->setAttribute('stop-color', '#' . dechex($oc));
//        $gradient
//            ->addChild($innerStop)
//            ->addChild($outerStop);
//        $ellipse->addChild($gradient);

//        'stop-color', 'stop-opacity',

//            <stop offset="10%" stop-color="gold" />
//      <stop offset="95%" stop-color="red" />

        $this->_doc->addChild($ellipse);
        return true;
    }

    public function line(int $x1, int $y1, int $x2, int $y2, int $color): ?bool
    {
        $line = new SVGLine($x1, $y1, $x2, $y2);
        $line->setStyle('stroke', '#' . dechex($color));
        $this->_doc->addChild($line);
        return true;
    }

    public function text(int $size, int $x, int $y, string $string, int $color): ?bool
    {
        $font = new SVGFont('openGost', 'OpenGostTypeA-Regular.ttf');
        $this->_doc->addChild($font);

        $this->_doc->addChild(
            (new SVGText($string, $x, $y))
            ->setFont($font)
            ->setSize($size *2.5 . 'px')
            ->setStyle('stroke', '#' . dechex($color))
            ->setStyle('stroke-width', 1)
        );

        return false;
    }

    public function filledRectangle(int $x1, int $y1, int $x2, int $y2, int $color): ?bool
    {
        // TODO: Implement filledRectangle() method.
        $square = new SVGRect($x1, $y1, $x2-$x1, $y2-$y1);
        $square->setStyle('fill', '#' . dechex($color));
        $this->_doc->addChild($square);
        return true;
    }

    public function filledPolygon(array $points, ?int $color = null): ?bool
    {
        $poly = (new SVGPolyline($points))
            ->setStyle('stroke', '#' . dechex($color))
            ->setStyle('fill', '#' . dechex($color))
            ->setStyle('stroke-width', 1);

        $this->_doc->addChild($poly);
        return true;
    }
}