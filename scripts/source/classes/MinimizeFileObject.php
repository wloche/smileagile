<?php


namespace Scripts;


class MinimizeFileObject
{

    private $file;

    public function __construct(\SplFileInfo $file)
    {
        $this->file = $file;
    }

    public function isExtension($ext)
    {
        return $this->file->getExtension() === $ext;
    }

    public function isMinified()
    {
        return self::endsWith($this->file->getFilename(), '.min.css');
    }

    public function isMinifiedExist()
    {
        $f = $this->file->getBasename($this->file->getExtension()) . 'min.' . $this->file->getExtension();

        return file_exists($this->file->getPath() . DIRECTORY_SEPARATOR . $f);
    }


    /**
     *
     * @param $haystack
     * @param $needle
     * @return bool
     * @see https://www.geeksforgeeks.org/php-startswith-and-endswith-functions/
     */
    private static function endsWith($haystack, $needle): bool
    {
        return substr_compare($haystack, $needle, -strlen($needle)) === 0;
    }

}