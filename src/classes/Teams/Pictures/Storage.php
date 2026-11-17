<?php
/**
 * Interface Storage
 *
 * @package Teams\Pictures
 */

declare(strict_types=1);

namespace Teams\Pictures;

/**
 * Interface Storage
 *
 * Where the teams' pictures are kept: the local folder (dev, UAT, tests, the pictures uploaded before S3), or an S3
 * bucket served by CloudFront (production). {@see Storages} picks one.
 *
 * @package Teams\Pictures
 */
interface Storage
{
    /**
     * Keep a checked picture ({@see \Teams\Picture::check()}) under a new name: the content changes the name, so the
     * caches (CloudFront, the social platforms) never serve the previous one
     *
     * @param string $path The uploaded file
     * @param \Teams\Entity $team Its team
     * @param string $extension "jpg" or "png"
     * @param string $mimeType
     * @param int $width
     * @param int $height
     *
     * @return string Its name, the team's `picture_name`
     */
    public function put(string $path, \Teams\Entity $team, string $extension, string $mimeType, int $width, int $height): string;

    /**
     * Delete a picture, gone already or not
     *
     * @param string $name A `picture_name` of this storage
     */
    public function delete(string $name): void;

}
