<?php
/**
 * Class AssetTwigExtension
 *
 * @package Core/
 */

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
    /** @var array Vendors (CSS and JS) with their version */
    private const VENDORS = [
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
     * @return array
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
     * @return array
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('asset', [$this, 'asset']),
        ];
    }

    /**
     * Return the path of the asset
     *
     * @param string $file File
     * @return string
     *
     * @todo Implement Acl check
     */
    public function asset($file): string
    {
        if (strpos($file, 'http:') === 0) {
            //--- Not a local file
            return $file;
        }

        if (Env::isDev()) {
            //### Check if the non .min exists

            $fm = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'public' . $file;
            $ff = str_replace('.min.', '.', $fm);

            if (file_exists($ff)) {
                return str_replace('.min.', '.', $file);
            }

            return $file;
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
    public static function getVersion($basename): string
    {
        foreach (self::VENDORS as $vendor) {
            if (strpos($basename, $vendor['prefix']) === 0) {
                return $vendor['version'];
            }
        }

        return Env::getVersion();
    }

}