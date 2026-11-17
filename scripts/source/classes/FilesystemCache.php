<?php
/**
 * Class FilesystemCache
 *
 * Extends Twig\Cache\FilesystemCache, just keep the templates name
 * to help the consistency with .POT file.
 *
 * @package Scripts
 */

declare(strict_types=1);

namespace Scripts;

use Twig\Cache\FilesystemCache as TwigFilesystemCache;

/**
 * Class FilesystemCache
 *
 * Extends Twig\Cache\FilesystemCache, just keep the templates name
 * to help the consistency with .POT file.
 *
 * @package Scripts
 */
class FilesystemCache extends TwigFilesystemCache
{
    /** Directory */
    private string $_directory;

    /**
     * Constructor
     *
     * @param string $directory The root cache directory
     * @param int    $options   A set of options
     */
    public function __construct(string $directory, int $options = 0)
    {
        $this->_directory = rtrim($directory, '\/') . '/';
        parent::__construct($directory, $options);
    }

    /**
     * Generate the PHP file keeping the same filename on purpose
     *
     * @param string $name      Filename
     * @param string $className Classname
     *
     * @return string
     */
    public function generateKey(string $name, string $className): string
    {
        return $this->_directory . $name . '.php';
    }

}
