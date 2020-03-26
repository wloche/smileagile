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
//use Psr\Http\Message\UploadedFileInterface;
//use Slim\Psr7\Stream;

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
     * @param string $url
     * @throws NotFound
     * @throws Range
     */
    private function __construct($url)
    {
        $this->url = $url;
        if (file_exists($url)) {
            $path = $url;
        } else {
            $path = realpath(dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . $url);
            if (!$path) {
                throw new NotFound("'$url' is not a valid URL");
            }
        }
        $this->exif = exif_read_data($path, 'COMPUTED');
        if (!$this->exif) {
            throw new Range("'$url' is not a valid Image");
        }
    }

    /**
     * Factory
     *
     * @param object|string $obj Can be {@see \Teams\Entity}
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
            case is_string($obj):
                return new self($obj);
//            case $obj instanceof UploadedFileInterface:
//                var_dump($obj->getStream(), $obj->getClientMediaType());
//                return new self($obj->getStream());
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
     * Get COMPUTED.Width
     * @return int|null
     */
    public function getWidth(): ?int
    {
        return $this->exif['COMPUTED']['Width'];
    }

    /**
     * Get COMPUTED.Height
     * @return int|null
     */
    public function getHeight(): ?int
    {
        return $this->exif['COMPUTED']['Height'];
    }

    /**
     * Get MimeType
     * @return string|null
     */
    public function getMimeType(): ?string
    {
        return $this->exif['MimeType'];
    }

}