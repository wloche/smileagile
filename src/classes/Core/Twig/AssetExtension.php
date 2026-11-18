<?php
/**
 * Class AssetTwigExtension
 *
 * @package Core/
 */

declare(strict_types=1);

namespace Core\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Core\Env;

/**
 * Class AssetTwigExtension
 *
 * @package Core
 */
class AssetExtension extends AbstractExtension
{
    /** @var array<array{prefix: string, version: string}> Vendors (CSS and JS) with their version */
    private const array VENDORS = [
        [
            'prefix' => 'bulma',
            'version' => '0.9.0'
        ],
        [
            'prefix' => 'clipboard.min.js',
            'version' => '2.0.11'
        ]
    ];

    /**
     * Return the filters to make visible withing the Twig templates
     *
     * @return \Twig\TwigFilter[]
     */
    public function getFilters(): array
    {
        return [];
    }

    /**
     * Return the functions to make visible withing the Twig templates
     *
     * Add this function:
     * - @uses asset()
     *
     * @return TwigFunction[]
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('asset', [$this, 'asset']),
        ];
    }

    /**
     * Return the path of the asset, versioned: a new address when it changes, the browsers keep the assets a month
     * - production: the release's version in the path (release.sh copies the minified files there)
     * - dev: the source file (not its .min one), its modification time as a parameter (?v=)
     *
     * @param string $file File
     * @return string
     *
     * @todo Implement Acl check
     */
    public function asset(string $file): string
    {
        if (strpos($file, 'http:') === 0) {
            //--- Not a local file
            return $file;
        }

        if (Env::isDev()) {
            //--- The source file when it exists (not its .min one), its modification time in the address: the browsers
            //--- keep the assets a month, a changed file gets a new address (production: the release's version, below)
            $public = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'public';
            $source = str_replace('.min.', '.', $file);
            if (file_exists($public . $source)) {
                $file = $source;
            }
            $modified = @filemtime($public . $file);

            return $modified ? $file . '?v=' . $modified : $file;
        }

        $info = pathinfo($file);
        $version = self::getVersion($info['basename']);

        return $info['dirname'] . DIRECTORY_SEPARATOR . $version . DIRECTORY_SEPARATOR . $info['basename'];
    }

    /**
     * Return the asset to be used for the asset
     *
     * @param string $basename Basename of the asset to be tested
     * @return string Version for the asset
     */
    public static function getVersion(string $basename): string
    {
        foreach (self::VENDORS as $vendor) {
            if (strpos($basename, $vendor['prefix']) === 0) {
                return $vendor['version'];
            }
        }

        return Env::getVersion();
    }

}