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

    /** @var int Index for info width */
    private const INFO_WIDTH = 0;
    /** @var int Index for info height */
    private const INFO_HEIGHT = 1;
    /** @var string Index for info MIME */
    private const INFO_MIME = 'mime';

    /** @var array info on the image */
    private $info = [
        self::INFO_WIDTH  => null,
        self::INFO_HEIGHT => null,
        self::INFO_MIME   => null
    ];

    /**
     * Image constructor.
     * @param string $url
     * @throws NotFound
     * @throws Range
     */
    private function __construct(string $url)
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

        $this->info = @getimagesize($path);
        if (!$this->info) {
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
     * Factory with a default image: the one of the object, or $default when it has no image (or a corrupted one)
     *
     * @param object|string $obj Can be {@see \Teams\Entity}
     * @param string $default Web path (from /public) of the default image
     * @return static
     * @throws NotFound The default image does not exist
     * @throws NotImplemented
     * @throws Range The default image is not valid
     */
    public static function factoryOrDefault($obj, string $default): self
    {
        try {
            return self::factory($obj);
        } catch (NotFound | Range $e) {
            //--- No image (f.e. a Team without picture) or corrupted
            return self::factory($default);
        }
    }

    /**
     * Is it a valid image?
     * @return bool
     */
    public function isValid(): bool
    {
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
        return $this->info[self::INFO_WIDTH];
    }

    /**
     * Get COMPUTED.Height
     * @return int|null
     */
    public function getHeight(): ?int
    {
        return $this->info[self::INFO_HEIGHT];
    }

    /**
     * Get MimeType
     * @return string|null
     * @usedBy src/templates/vote-og.html
     */
    public function getMimeType(): ?string
    {
        return $this->info[self::INFO_MIME];
    }

}