<?php
/**
 * Class Image
 * @package Core
 */

declare(strict_types=1);
namespace Core;

use Core\Exception\NotFound;
use Core\Exception\NotImplemented;
use Core\Exception\Range;

/**
 * Class Image
 * @package Core
 */
class Image
{
    /** @var string URL */
    private $url;
    /** @var string Exif info on the image */
    private $exif;

    /**
     * Image constructor.
     * @param $url
     * @throws NotFound
     * @throws Range
     */
    private function __construct($url)
    {
        $this->url = $url;

        $path = realpath(dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . $url);
        if (!$path) {
            throw new NotFound("'$url' is not a valid URL");
        }
        $this->exif = exif_read_data($path);
        if (!$this->exif) {
            throw new Range("'$url' is not a valid Image");
        }
    }

    /**
     * Factory
     *
     * @param object $obj Can be \Teams\Entity
     * @return static
     * @throws NotFound
     * @throws NotImplemented
     * @throws Range
     */
    public static function factory($obj): self
    {
        switch (true) {
            case $obj instanceOf \Teams\Entity:
                return new self($obj->getPictureName(true));
            default:
                throw new NotImplemented(__METHOD__ . '(): ' . get_class($obj) . ' is not implemented');
        }
    }

    /**
     * Is it a valid image?
     * @return bool
     */
    public function isValid(): bool
    {
        if ($this->exif === false) {
            return false;
        }
        if ($this->getHeight() <= 0 || $this->getWidth() <= 0) {
            return false;
        }
        return true;
    }

    /**
     * Get image URL
     * @return string
     * @todo Should it be URI or URL?
     */
    public function getUrl(): string
    {
        return $this->url;
    }

    /**
     * Get ExifImageWidth
     * @return int|null
     */
    public function getWidth(): ?int
    {
        return $this->exif['ExifImageWidth'];
    }

    /**
     * Get ExifImageLength
     * @return int|null
     */
    public function getHeight(): ?int
    {
        return $this->exif['ExifImageLength'];
    }

}