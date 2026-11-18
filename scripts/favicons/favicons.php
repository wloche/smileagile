<?php
/**
 * Generate the PNG favicons from the logo's shapes (public/assets/images/favicon-v2.svg, favicon-full-bleed.svg)
 *
 * A backup plan: the PNGs are made with Photoshop, from favicon-v2.svg. This script overwrites them (with slightly
 * different proportions): give it the files to generate.
 *
 * No SVG rasterizer needed: GD draws the same circle and spark, 8 times bigger, then scales them down (anti-aliasing).
 * - The favicons (transparent): the spark in the indigo circle, as favicon-v2.svg
 * - The icons cropped by the system (iOS home screen, Android's maskable): the indigo on the whole square, the spark
 *   in the safe zone, as favicon-full-bleed.svg
 *
 * Usage (the dev container has GD), all of them or only the ones given:
 *   docker exec -w /var/www/src smileagile-web-dev php scripts/favicons/favicons.php [favicon-v2-32.png ...]
 *
 * @package Tools
 */

declare(strict_types=1);

const SUPERSAMPLING = 8;

/** @var array[] The spark's points, in the SVGs' 24x24 viewBox: M13 3L6 13H12L11 21L18 11H12L13 3Z */
const SPARK = [[13, 3], [6, 13], [12, 13], [11, 21], [18, 11], [12, 11]];

const INDIGO = [0x4F, 0x46, 0xE5];
const PURPLE = [0xA8, 0x55, 0xF7];
const WHITE = [0xFF, 0xFF, 0xFF];

/** @var array<string, bool> The PNGs: is it full bleed? */
const ICONS = [
    'favicon-v2-32.png'  => false, // The browsers' tab
    'favicon-v2-128.png' => false, // Windows' small tile
    'favicon-v2-196.png' => false, // Android's shortcut, Windows' medium tile
    'favicon-v2-152.png' => true,  // iPad
    'favicon-v2-167.png' => true,  // iPad Pro
    'favicon-v2-180.png' => true,  // iPhone (the Apple touch icon)
    'favicon-v2-192.png' => true,  // The manifest (maskable: cropped by Android)
    'favicon-v2-512.png' => true,  // The manifest (maskable), Windows' large tile
];

/**
 * Draw an icon
 *
 * @param int  $size      Width and height, in pixels
 * @param bool $fullBleed The indigo on the whole square (cropped by the system), else a circle on a transparent one
 *
 * @return GdImage
 */
function icon(int $size, bool $fullBleed): GdImage
{
    $big = $size * SUPERSAMPLING;
    $unit = $big / 24; // One unit of the SVGs' viewBox

    $image = imagecreatetruecolor($big, $big);
    imagesavealpha($image, true);
    imagealphablending($image, false);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    imagealphablending($image, true);

    $indigo = imagecolorallocate($image, ...INDIGO);
    if ($fullBleed) {
        imagefilledrectangle($image, 0, 0, $big - 1, $big - 1, $indigo);
        $scale = 0.72; // The spark in the safe zone
    } else {
        imagefilledellipse($image, (int) (12 * $unit), (int) (12 * $unit), (int) (20 * $unit), (int) (20 * $unit), $indigo);
        $scale = 1;
    }

    // The spark, scaled around the center
    $points = [];
    foreach (SPARK as [$x, $y]) {
        $points[] = (int) round((12 + ($x - 12) * $scale) * $unit);
        $points[] = (int) round((12 + ($y - 12) * $scale) * $unit);
    }

    imagefilledpolygon($image, $points, imagecolorallocate($image, ...PURPLE));

    // Its white stroke (1 unit, round joins), over the fill as in SVG: thick segments and a disc on each point
    $white = imagecolorallocate($image, ...WHITE);
    $stroke = $unit * $scale;
    imagesetthickness($image, (int) round($stroke));
    $count = count($points) / 2;
    for ($i = 0; $i < $count; $i++) {
        $j = ($i + 1) % $count;
        imageline($image, $points[2 * $i], $points[2 * $i + 1], $points[2 * $j], $points[2 * $j + 1], $white);
        imagefilledellipse($image, $points[2 * $i], $points[2 * $i + 1], (int) round($stroke), (int) round($stroke), $white);
    }
    imagesetthickness($image, 1);

    // Scaled down: anti-aliased
    $small = imagecreatetruecolor($size, $size);
    imagesavealpha($small, true);
    imagealphablending($small, false);
    imagefill($small, 0, 0, imagecolorallocatealpha($small, 0, 0, 0, 127));
    imagecopyresampled($small, $image, 0, 0, 0, 0, $size, $size, $big, $big);

    return $small;
}

$folder = dirname(__DIR__, 2) . '/public/assets/images';
$only = array_slice($argv, 1);
foreach (ICONS as $file => $fullBleed) {
    if ($only && !in_array($file, $only, true)) {
        continue;
    }
    $size = (int) preg_replace('/^.*-(\d+)\.png$/', '$1', $file); // The last number: not v2's
    imagepng(icon($size, $fullBleed), "$folder/$file", 9);
    echo "$file: {$size}x{$size}" . ($fullBleed ? ', full bleed' : '') . "\n";
}
