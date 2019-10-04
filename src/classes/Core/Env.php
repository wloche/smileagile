<?php
/**
 * Class Env
 *
 * @package Core
 */

namespace Core;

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
    private const VERSION_MINOR = 7;
    /** Patch version */
    private const VERSION_PATCH = 0;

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

}