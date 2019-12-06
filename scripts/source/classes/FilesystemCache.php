<?php
/**
 * Class FilesystemCache
 *
 * Extends Twig\Cache\FilesystemCache, just keep the templates name
 * to help the consistency with .POT file.
 *
 * @package Scripts
 */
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
    /** @var string Directory */
    private $_directory;

    /**
     * Constructor
     *
     * @param string $directory The root cache directory
     * @param int    $options   A set of options
     */
    public function __construct($directory, $options = 0)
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
    public function generateKey($name, $className): string
    {
        return $this->_directory . $name . '.php';
    }

}
