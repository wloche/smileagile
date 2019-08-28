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
    const VERSION_MAJOR = 0;
    /** Minor version */
    const VERSION_MINOR = 3;
    /** Patch version */
    const VERSION_PATCH = 61;

    /**
     * Is-it a dev instance?
     *
     * @return bool
     * @todo Code it thanks to AWS $_SERVER values
     */
    public static function isDev()
    {
        return false;
    }

    /**
     * Get the current version
     * @return string
     */
    public static function getVersion()
    {
        return implode('.', [self::VERSION_MAJOR, self::VERSION_MINOR, self::VERSION_PATCH]);
    }

    /**
     * Get the API key
     * @return string
     * @todo Code it thanks to AWS $_SERVER values
     */
    public static function getApiKey()
    {
        return '';
    }

}