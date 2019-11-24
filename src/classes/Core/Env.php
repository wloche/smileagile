<?php
/**
 * Class Env
 *
 * @package Core
 */

namespace Core;

use Core\Exception\Env as EnvException;

/**
 * Class Env
 *
 * @package Core
 */
class Env
{

    /** Major version */
    private const VERSION_MAJOR = 0;
    /** Minor version */
    private const VERSION_MINOR = 11;
    /** Patch version */
    private const VERSION_PATCH = 1;

    /** @var string Admin's email */
    private const ADMIN_EMAIL = 'admin@happiness.loche.info';
    /** @var string Admin's name */
    private const ADMIN_NAME = 'Admin';
    /** @var string Subject used on the contact email */
    private const ADMIN_EMAIL_SUBJECT = 'Team Happiness';

    /**
     * Is-it a dev instance?
     *
     * @return bool
     * @todo Code it thanks to AWS $_SERVER values
     */
    public static function isDev(): bool
    {
        return false;
    }

    /**
     * Get the service's name
     *
     * @return string
     */
    public static function getName(): string
    {
        return 'Team happiness is happening';
    }

    /**
     * Get the current version
     *
     * @return string
     */
    public static function getVersion(): string
    {
        return implode('.', [self::VERSION_MAJOR, self::VERSION_MINOR, self::VERSION_PATCH]);
    }

    /**
     * Get the API key
     *
     * @return string
     * @todo Code it thanks to AWS $_SERVER values
     */
    public static function getApiKey(): string
    {
        return '';
    }

    /**
     * Get the JWT secret
     *
     * @return string
     *
     * @throws EnvException "JWT_SECRET env variable is not set"
     */
    public static function getJwtSecret(): string
    {
        if (!self::isDev() && !getenv('JWT_SECRET')) {
            throw new EnvException('JWT_SECRET env variable is not set');
        }
        return getenv('JWT_SECRET') ?: 'JWT_SECRET';
    }

    /**
     * Get the admin's email
     *
     * @return string
     */
    public static function getAdminEmail(): string
    {
        return self::ADMIN_EMAIL;
    }

    /**
     * Get the admin's name
     *
     * @return string
     */
    public static function getAdminName(): string
    {
        return self::ADMIN_NAME;
    }

    /**
     * Get the subject for the admin's email
     *
     * @return string
     */
    public static function getAdminEmailSubject(): string
    {
        return self::ADMIN_EMAIL_SUBJECT;
    }

}