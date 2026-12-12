<?php
/**
 * Class S3Storage
 *
 * @package Teams\Pictures
 */

declare(strict_types=1);

namespace Teams\Pictures;

use Aws\S3\S3Client;

/**
 * Class S3Storage
 *
 * The teams' pictures in an S3 bucket (production), served by CloudFront: its behavior `/media/*` reads the bucket
 * (Origin Access Control), the instance only writes, with its role (no keys). A name is the object's key, its web path
 * too, and its size (no file to read it from), f.e. `media/teams/0f3a…c4-1200x630.jpg`. Never changed once written,
 * cached a day: a removed picture leaves CloudFront's cache within a day (its name unique, a new picture is a new
 * address).
 *
 * @see https://github.com/wloche/smileagile/blob/main/aws-deployment.md#10-team-pictures-in-s3 The bucket, CloudFront's
 *      origin and behavior, the role's policy
 *
 * @package Teams\Pictures
 */
class S3Storage implements Storage
{
    /** The objects' prefix: their key, their path behind CloudFront */
    public const string PREFIX = 'media/teams/';

    /** Its objects' cache: a day, a removed picture gone from CloudFront by then (before 1.14.2: a year) */
    public const string CACHE_CONTROL = 'public, max-age=86400, immutable';


    private S3Client $client;

    /**
     * @param string $bucket
     * @param S3Client|null $client By default: the bucket's region, the instance's role
     */
    public function __construct(private readonly string $bucket, ?S3Client $client = null)
    {
        $this->client = $client ?? new S3Client(['region' => Storages::region(), 'version' => '2006-03-01']);
    }

    /**
     * Is it a picture of this storage?
     *
     * @param string $name A `picture_name`
     *
     * @return bool
     */
    public static function owns(string $name): bool
    {
        return str_starts_with($name, self::PREFIX);
    }

    /** @inheritDoc */
    public function put(string $path, \Teams\Entity $team, string $extension, string $mimeType, int $width, int $height): string
    {
        $key = self::PREFIX . Storages::hash($path, $team) . "-{$width}x{$height}." . $extension;
        $this->client->putObject([
            'Bucket'       => $this->bucket,
            'Key'          => $key,
            'SourceFile'   => $path,
            'ContentType'  => $mimeType,
            'CacheControl' => self::CACHE_CONTROL,
        ]);

        return $key;
    }

    /** @inheritDoc */
    public function delete(string $name): void
    {
        try {
            $this->client->deleteObject(['Bucket' => $this->bucket, 'Key' => $name]);
        } catch (\Aws\Exception\AwsException $e) {
            trigger_error(__METHOD__ . "(): cannot delete $name: " . $e->getAwsErrorMessage(), E_USER_WARNING);
        }
    }

}
