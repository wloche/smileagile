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

    /** Index for info width */
    private const int INFO_WIDTH = 0;
    /** Index for info height */
    private const int INFO_HEIGHT = 1;
    /** Index for info MIME */
    private const string INFO_MIME = 'mime';

    /** @var array<int|string, mixed>|false Info on the image (getimagesize()'s), checked: an array once built */
    private array|false $info = [
        self::INFO_WIDTH  => null,
        self::INFO_HEIGHT => null,
        self::INFO_MIME   => null
    ];

    /**
     * Image constructor.
     * @param string $url
     * @param array|null $info Its size and type when it's not a local file (getimagesize()'s keys), read otherwise
     * @throws NotFound
     * @throws Range
     */
    private function __construct(private readonly string $url, ?array $info = null)
    {
        if ($info !== null) {
            //--- Not a local file (f.e. a team's picture in S3): its size and type, known
            $this->info = $info;
            return;
        }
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
     * @return self
     * @throws NotFound
     * @throws NotImplemented
     * @throws Range
     */
    public static function factory($obj): self
    {
        switch (true) {
            case $obj instanceOf \Teams\Entity && \Teams\Pictures\S3Storage::owns((string) $obj->getPictureName()):
                //--- In S3, served by CloudFront: checked at upload, its size in its name
                [$width, $height] = \Teams\Picture::sizeFromName($obj->getPictureName());
                return new self($obj->getPictureName(true), [
                    self::INFO_WIDTH  => $width,
                    self::INFO_HEIGHT => $height,
                    self::INFO_MIME   => \Teams\Picture::mimeType($obj->getPictureName()),
                ]);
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
     * @return self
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