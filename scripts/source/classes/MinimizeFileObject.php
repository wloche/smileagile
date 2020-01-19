<?php
/**
 * Class MinimizeFileObject
 *
 * @package Scripts
 */

namespace Scripts;

require_once __DIR__ . '/../../../src/classes/Core/Env.php';

use Core\Env;
use RuntimeException;
use SplFileInfo;

/**
 * Class MinimizeFileObject
 *
 * @package Scripts
 */
class MinimizeFileObject
{
    /** @var SplFileInfo File */
    private $file;

    /**
     * Constructor
     *
     * @param SplFileInfo $file
     */
    public function __construct(SplFileInfo $file)
    {
        $this->file = $file;
    }

    /**
     * Check the extension
     *
     * @param string $ext extension
     *
     * @return bool
     */
    public function isExtension($ext)
    {
        return $this->file->getExtension() === $ext;
    }

    /**
     * Check if the file is a .min.xx
     *
     * @return bool
     */
    public function isMinified()
    {
        $ext = $this->file->getExtension();
        return self::endsWith($this->file->getFilename(), ".min.$ext");
    }

    /**
     * Check if the .min.xx exists for the current file
     *
     * @return bool
     */
    public function isMinifiedExist()
    {
        return file_exists($this->file->getPath() . DIRECTORY_SEPARATOR . $this->getMinified());
    }

    /**
     * Get the filename of the .min.xx equivalent
     *
     * @return string
     */
    public function getMinified()
    {
        return $this->file->getBasename($this->file->getExtension()) . 'min.' . $this->file->getExtension();
    }

    /**
     * Copy a file to its /version/***.min.xx
     */
    public function copy()
    {
        if (strpos($this->file->getBasename(), 'bulma') === 0) {
            $version = Env::getBulmaVersion();
        } else {
            $version = Env::getVersion();
        }

        $dir = $this->file->getPath() . DIRECTORY_SEPARATOR . $version;
        if (!is_dir($dir) && !mkdir($dir) && !is_dir($dir)) {
            throw new RuntimeException("'$dir' cannot be created");
        }

//        echo "## Copy '" . $this->file->getRealPath() . "' to '" . $dir . DIRECTORY_SEPARATOR . $this->file->getBasename() . "\n";
        $res = copy(
            $this->file->getRealPath(),
            $dir . DIRECTORY_SEPARATOR . $this->file->getBasename()
        );
        if (!$res) {
            throw new RuntimeException("'" . $this->file->getBasename() . "' cannot be copied to '$version'");
        }
    }

    /**
     * Is the string ends with xx
     *
     * @param string $haystack
     * @param string $needle
     *
     * @return bool
     * 
     * @see https://www.geeksforgeeks.org/php-startswith-and-endswith-functions/
     */
    private static function endsWith($haystack, $needle): bool
    {
        return substr_compare($haystack, $needle, -strlen($needle)) === 0;
    }

}