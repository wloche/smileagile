<?php
/**
 * Class Storages
 *
 * @package Teams\Pictures
 */

declare(strict_types=1);

namespace Teams\Pictures;

use Core\Env;

/**
 * Class Storages
 *
 * The teams' pictures' storages: S3 for the new pictures in production, when its bucket is configured (the Elastic
 * Beanstalk environment property `TEAM_PICTURES_BUCKET`, its region `TEAM_PICTURES_REGION`); the local folder
 * otherwise (dev, UAT, tests). A picture stays in the storage it was put in: its name tells which.
 *
 * @package Teams\Pictures
 */
final class Storages
{
    /** The bucket's region by default: the production's */
    public const string DEFAULT_REGION = 'us-east-1';

    /**
     * The storage of the new pictures
     *
     * @return Storage
     */
    public static function forUpload(): Storage
    {
        $bucket = self::bucket();

        return $bucket !== null ? new S3Storage($bucket) : new LocalStorage();
    }

    /**
     * The storage of a picture, from its name; null for an S3 picture without a bucket (f.e. a production's database
     * restored in dev): left alone
     *
     * @param string $name A `picture_name`
     *
     * @return Storage|null
     */
    public static function forName(string $name): ?Storage
    {
        if (!S3Storage::owns($name)) {
            return new LocalStorage();
        }
        $bucket = self::bucket();

        return $bucket !== null ? new S3Storage($bucket) : null;
    }

    /**
     * Delete a picture in its storage (S3 or the local folder); none (an empty `picture_name`): nothing to do. Never
     * throws: called once the team is changed, a failure leaves an orphan file and a warning, not a failed request
     * (f.e. the instance's credentials not fetched: the SDK's CredentialsException, not an AwsException)
     *
     * @param string|null $name A `picture_name`
     * @param Storage|null $storage By default, its own ({@see forName()})
     */
    public static function delete(?string $name, ?Storage $storage = null): void
    {
        if ((string) $name === '') {
            return;
        }
        try {
            ($storage ?? self::forName((string) $name))?->delete((string) $name);
        } catch (\Throwable $e) {
            trigger_error(__METHOD__ . "(): cannot delete $name: " . get_class($e) . ': ' . $e->getMessage(), E_USER_WARNING);
        }
    }

    /**
     * The web path of a picture, from /public: CloudFront's `/media/…` for S3, `/assets/images/teams/…` for a local file
     *
     * @param string $name A `picture_name`
     *
     * @return string
     */
    public static function webPath(string $name): string
    {
        return S3Storage::owns($name) ? '/' . $name : LocalStorage::WEB_PATH . basename($name);
    }

    /**
     * A picture's name: its team and its content, hashed (16 characters: `media/teams/{hash}-{width}x{height}.png` fits
     * `team.picture_name`, 48)
     *
     * @param string $path The picture
     * @param \Teams\Entity $team Its team
     *
     * @return string
     */
    public static function hash(string $path, \Teams\Entity $team): string
    {
        return substr(hash('sha256', $team->getUuid() . '|' . hash_file('sha256', $path)), 0, 16);
    }

    /**
     * The S3 bucket of the pictures: production only, when configured
     *
     * @return string|null
     */
    public static function bucket(): ?string
    {
        $bucket = getenv('TEAM_PICTURES_BUCKET');

        return Env::isProd() && is_string($bucket) && $bucket !== '' ? $bucket : null;
    }

    /**
     * The S3 bucket's region
     *
     * @return string
     */
    public static function region(): string
    {
        $region = getenv('TEAM_PICTURES_REGION');

        return is_string($region) && $region !== '' ? $region : self::DEFAULT_REGION;
    }

}
