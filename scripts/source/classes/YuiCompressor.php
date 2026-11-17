<?php
/**
 * Class YuiCompressor
 *
 * @package Scripts
 */

declare(strict_types=1);

namespace Scripts;

use RuntimeException;

/**
 * Class YuiCompressor
 *
 * @package Scripts
 */
class YuiCompressor
{

    /** @var string Version of YUIcompressor */
    private const VERSION = '2.4.8';

    /**
     * Check Java and YUIcompressor are present
     *
     * @throws RuntimeException
     */
    public static function check(): void
    {
        exec('java -version > /dev/null 2>&1', $output, $res);
        if (0 !== $res) {
            throw new RuntimeException('java is missing');
        }

        if (!file_exists(self::getYui())) {
            throw new RuntimeException(self::getYui() . ' is missing');
        }
    }

    /**
     * Get the YUIcompressor filename
     *
     * @return string
     */
    private static function getYui(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'yuicompressor-' . self::VERSION . '.jar';
    }

    /**
     * Execute YUIcompressor
     *
     * @param \SplFileInfo $file File to compress
     *
     * @return \SplFileInfo Compress file
     */
    private static function exec(\SplFileInfo $file): \SplFileInfo
    {
        $ext = $file->getExtension();
        $f = $file->getRealPath();
        $fm = $file->getPath() . DIRECTORY_SEPARATOR . (new MinimizeFileObject($file))->getMinified();
        exec('java -jar ' . self::getYui() . "  --type $ext --charset utf-8 $f > $fm", $output, $res);
        if ($res !== 0) {
            throw new RuntimeException("Minify '$f' has failed");
        }

        return new \SplFileInfo($fm);
    }

    /**
     * Minify a file
     *
     * @param \SplFileInfo $file File to compress
     *
     * @return MinimizeFileObject
     */
    public static function minify(\SplFileInfo $file): MinimizeFileObject
    {
        $f = self::exec($file);
        return new \Scripts\MinimizeFileObject($f);
    }

}