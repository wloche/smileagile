<?php
/**
 * Class Picture
 *
 * @package Teams
 */

declare(strict_types=1);

namespace Teams;

use Core\Exception\Unprocessable;

/**
 * Class Picture
 *
 * A team's picture: the vote page's sharing image (og:image), what a chat shows when the vote link is pasted. Checked
 * at upload, never resized nor cropped: the Open Graph size at least (a larger one may be cropped by the chats), JPEG
 * or PNG (every link preview reads them), a weight limit. Stored by {@see Pictures\Storage}: the local folder, or S3 in
 * production.
 *
 * @package Teams
 */
final class Picture
{
    /** @var int The Open Graph image's width: the minimum */
    public const WIDTH = 1200;

    /** @var int The Open Graph image's height: the minimum */
    public const HEIGHT = 630;

    /** @var int The upload's weight limit, in bytes (5 MB) */
    public const MAX_BYTES = 5 * 1024 * 1024;

    /** @var array<int, array{0: string, 1: string}> The accepted types: getimagesize()'s type => [extension, MIME type] */
    public const TYPES = [
        IMAGETYPE_JPEG => ['jpg', 'image/jpeg'],
        IMAGETYPE_PNG  => ['png', 'image/png'],
    ];

    /**
     * Check an uploaded picture: its weight, its type (read from its content, not its name), its size (at least the
     * Open Graph's)
     *
     * @param string $path The uploaded file
     *
     * @return array{0: string, 1: string, 2: int, 3: int} Its extension, its MIME type, its width and its height
     *
     * @throws Unprocessable Not a JPEG or PNG of 1200×630 at least, 5 MB at most
     */
    public static function check(string $path): array
    {
        $bytes = @filesize($path);
        if ($bytes === false || $bytes > self::MAX_BYTES) {
            throw new Unprocessable('The picture weighs more than 5 MB');
        }

        $info = @getimagesize($path);
        if (!$info || !isset(self::TYPES[$info[2]])) {
            throw new Unprocessable('The picture must be a JPEG or a PNG');
        }
        if ($info[0] < self::WIDTH || $info[1] < self::HEIGHT) {
            throw new Unprocessable(sprintf('The picture must be %d×%d px at least, not %d×%d', self::WIDTH, self::HEIGHT, $info[0], $info[1]));
        }

        return [...self::TYPES[$info[2]], $info[0], $info[1]];
    }

    /**
     * Larger than the Open Graph size: the chats may crop it
     *
     * @param int $width
     * @param int $height
     *
     * @return bool
     */
    public static function mayBeCropped(int $width, int $height): bool
    {
        return $width > self::WIDTH || $height > self::HEIGHT;
    }

    /**
     * The size of an S3 picture, from its name (`media/teams/{hash}-{width}x{height}.{ext}`); the minimum otherwise
     *
     * @param string $name
     *
     * @return array{0: int, 1: int}
     */
    public static function sizeFromName(string $name): array
    {
        return preg_match('/-(\d+)x(\d+)\.[a-z]+$/', $name, $size) ? [(int) $size[1], (int) $size[2]] : [self::WIDTH, self::HEIGHT];
    }

    /**
     * The MIME type of a stored picture, from its name's extension
     *
     * @param string $name
     *
     * @return string|null
     */
    public static function mimeType(string $name): ?string
    {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        foreach (self::TYPES as [$type, $mime]) {
            if ($type === $extension || ($extension === 'jpeg' && $type === 'jpg')) {
                return $mime;
            }
        }

        return null;
    }

}
