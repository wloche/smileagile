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

            $fm = __DIR__ . '/../../../../public' . $file;
            $ff = str_replace('.min.', '.', $fm);

            if (file_exists($ff)) {
                return str_replace('.min.', '.', $file);
            }

            return $file;
        }

        $info = pathinfo($file);

        if (strpos($info['basename'], 'bulma') === 0) {
            $version = Env::getBulmaVersion();
        } else {
            $version = Env::getVersion();
        }

        return $info['dirname'] . DIRECTORY_SEPARATOR . $version . DIRECTORY_SEPARATOR . $info['basename'];
    }

}