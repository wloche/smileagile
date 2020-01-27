<?php
/**
 * Class Env
 *
 * @package Core
 */

namespace Core;

use Core\Exception\Env as EnvException;
use PDO;

/**
 * Class Env
 *
 * @package Core
 */
class Env
{

    /** @var int Major version */
    private const VERSION_MAJOR = 0;
    /** @var int Minor version */
    private const VERSION_MINOR = 19;
    /** @var int Patch version */
    private const VERSION_PATCH = 2;

    /** @var string Bulma's version */
    private const BULMA_VERSION = '0.8.0';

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
        return 'Smile Agile';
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
     * Get the Bulma's version
     *
     * @return string
     */
    public static function getBulmaVersion(): string
    {
        return self::BULMA_VERSION;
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
        return getenv('JWT_SECRET') ?: 'superSecretKey';
    }

    /**
     * Get the relaxed host names
     *
     * @see https://github.com/tuupola/slim-jwt-auth/issues/135
     * Well... Not convinced of the tweak. Relying on the X-Forwarded-Proto header seems not great as well :(
     * In the meantime, relying on AWS stack
     *
     * @return array
     *
     * @todo Redirect http to https call via AWS (currently done via redirect)
     * @todo Redirect the root to www. via AWS
     */
    public static function getRelaxedHosts(): array
    {
        return [ 'localhost', '127.0.0.1', Settings::getInstance()->host->domain_name ];
    }

    /**
     * Get the Password Pepper
     *
     * @return string
     *
     * @throws EnvException "PWD_PEPPER env variable is not set"
     */
    public static function getPwdPepper(): string
    {
        if (!self::isDev() && !getenv('PWD_PEPPER')) {
            throw new EnvException('PWD_PEPPER env variable is not set');
        }
        return getenv('PWD_PEPPER') ?: 'superSecretPepper';
    }

    /**
     * Get the admin's email
     *
     * @return string
     */
    public static function getAdminEmail(): string
    {
        return Settings::getInstance()->contact_webmaster->email;
    }

    /**
     * Get the admin's name
     *
     * @return string
     */
    public static function getAdminName(): string
    {
        return Settings::getInstance()->contact_webmaster->name;
    }

    /**
     * Get the subject for the admin's email
     *
     * @return string
     */
    public static function getAdminEmailSubject(): string
    {
        return Settings::getInstance()->contact_webmaster->subject;
    }

    /**
     * Get the database instance
     *
     * @return PDO
     */
    public static function getDb(): PDO
    {
        $db['host']   = array_key_exists('RDS_HOSTNAME', $_SERVER)
            ? $_SERVER['RDS_HOSTNAME']
            : '127.0.0.1';
        $db['port'] = array_key_exists('RDS_PORT', $_SERVER)
            ? (int) $_SERVER['RDS_PORT']
            : 3306;

        $db['user']   = array_key_exists('RDS_USERNAME', $_SERVER)
            ? $_SERVER['RDS_USERNAME']
            : 'th_user';
        $db['pass']   = array_key_exists('RDS_PASSWORD', $_SERVER)
            ? $_SERVER['RDS_PASSWORD']
            : 'MySDB4TH';
        $db['dbname'] = 'team_happiness';

        $pdo = new PDO('mysql:host=' . $db['host'] . ';port=' . $db['port'] . ';dbname=' . $db['dbname'],
            $db['user'], $db['pass']);

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

}