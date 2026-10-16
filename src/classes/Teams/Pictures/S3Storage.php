<?php
/**
 * Class S3Storage
 *
 * @package Teams\Pictures
 */

namespace Teams\Pictures;

use Aws\S3\S3Client;

/**
 * Class S3Storage
 *
 * The teams' pictures in an S3 bucket (production), served by CloudFront: its behavior `/media/*` reads the bucket
 * (Origin Access Control), the instance only writes, with its role (no keys). A name is the object's key, its web path
 * too, and its size (no file to read it from), f.e. `media/teams/0f3a…c4-1200x630.jpg`. Never changed once written:
 * cached for a year.
 *
 * @see aws-deployment.md: the bucket, CloudFront's origin and behavior, the role's policy
 *
 * @package Teams\Pictures
 */
class S3Storage implements Storage
{
    /** @var string The objects' prefix: their key, their path behind CloudFront */
    public const PREFIX = 'media/teams/';

    /** @var string */
    private $bucket;

    /** @var S3Client */
    private $client;

    /**
     * @param string $bucket
     * @param S3Client|null $client By default: the bucket's region, the instance's role
     */
    public function __construct(string $bucket, ?S3Client $client = null)
    {
        $this->bucket = $bucket;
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
            'CacheControl' => 'public, max-age=31536000, immutable',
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
