<?php
/**
 * Class Env
 *
 * @package Core
 */

declare(strict_types=1);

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
    private const VERSION_MAJOR = 1;
    /** @var int Minor version */
    private const VERSION_MINOR = 9;
    /** @var int Patch version */
    private const VERSION_PATCH = 0;

    /** @var string Default Open Graph image (web path from /public) of the pages without a specific one: %s, its language */
    private const DEFAULT_OG_IMAGE = '/assets/images/og-SmileAgile-v5-%s.png';

    /** @var string Internal environment tag: DEV */
    private const _DEV = 'dev';
    /** @var string Internal environment tag: UAT */
    private const _UAT = 'uat';
    /** @var string Internal environment tag: PROD */
    private const _PROD = 'prod';

    /** @var string _DEV, _UAT, _PROD */
    private const DEPLOYED_ENV = self::_PROD;

    /**
     * Is-it a dev instance?
     *
     * @return bool
     */
    public static function isDev(): bool
    {
        return self::DEPLOYED_ENV === self::_DEV;
    }
    /**
     * Is-it a UAT instance?
     *
     * @return bool
     */
    public static function isUat(): bool
    {
        return self::DEPLOYED_ENV === self::_UAT;
    }
    /**
     * Is-it a PROD instance?
     *
     * @return bool
     */
    public static function isProd(): bool
    {
        return self::DEPLOYED_ENV === self::_PROD;
    }

    /**
     * Get the service's name
     *
     * @return string
     */
    public static function getName(): string
    {
        return (Settings::getInstance())->service->name;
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
     * Get the JWT secret
     *
     * @return string
     *
     * @throws EnvException "JWT_SECRET env variable is not set"
     */
    public static function getJwtSecret(): string
    {
        if (self::isProd() && !getenv('JWT_SECRET')) {
            throw new EnvException('JWT_SECRET env variable is not set');
        }
        return getenv('JWT_SECRET') ?: 'v3rySup3rDuperExtraL0NGS3cretKey';
    }

    /**
     * The secrets CloudFront sends to the origin (`Middleware\OriginVerify`): the current one, and the previous one
     * during a rotation; a value shorter than 32 characters is ignored
     *
     * @return string[] Empty: none set (production: the site in maintenance, @see Settings::isOriginSecretMissing())
     */
    public static function getOriginSecrets(): array
    {
        $secrets = array_map(static fn (string $name) => (string) getenv($name), ['ORIGIN_VERIFY_SECRET', 'ORIGIN_VERIFY_SECRET_PREVIOUS']);

        return array_values(array_filter($secrets, static fn (string $secret) => strlen($secret) >= 32));
    }

    /**
     * Get the relaxed host names
     *
     * @see https://github.com/tuupola/slim-jwt-auth/issues/135
     * Well... Not convinced of the tweak. Relying on the X-Forwarded-Proto header seems not great as well :(
     * In the meantime, relying on AWS stack
     *
     * @return string[]
     *
     * @todo Redirect http to https call via AWS (currently done via redirect)
     * @todo Redirect the root to www. via AWS
     */
    public static function getRelaxedHosts(): array
    {
        return [
            'localhost',
            '127.0.0.1',
            Settings::getInstance()->host->domain_name,
            'Smileagile-prod-env.eba-afu9wgkr.us-east-1.elasticbeanstalk.com'
        ];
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
        if (self::isProd() && !getenv('PWD_PEPPER')) {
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
     * Get the support's email: the bug reports ("Report an issue")
     *
     * @return string
     */
    public static function getSupportEmail(): string
    {
        return Settings::getInstance()->contact_support->email;
    }

    /**
     * Get the security's email: the vulnerability reports (security.txt, the privacy policy)
     *
     * @return string
     */
    public static function getSecurityEmail(): string
    {
        return Settings::getInstance()->contact_security->email;
    }

    /**
     * Get the feedback's email: the general feedback, the ideas ("Contact me")
     *
     * @return string
     */
    public static function getFeedbackEmail(): string
    {
        return Settings::getInstance()->contact_feedback->email;
    }

    /**
     * Get the default Open Graph image (web path from /public): its headline in French or English
     *
     * @param string $locale F.e. "fr-FR" (Locale::getHtmlLocale()): French, else English
     * @return string
     */
    public static function getDefaultOgImage(string $locale = ''): string
    {
        return sprintf(self::DEFAULT_OG_IMAGE, str_starts_with(strtolower($locale), 'fr') ? 'fr' : 'en');
    }

    /**
     * Get the database instance
     *
     * @return PDO
     */
    public static function getDb(): PDO
    {
        $db = [
            'host'   => getenv('RDS_HOSTNAME') ?: '127.0.0.1',
            'port'   => getenv('RDS_PORT')     ?: '3306',
            'user'   => getenv('RDS_USERNAME') ?: 'th_user',
            'pass'   => getenv('RDS_PASSWORD') ?: 'MySDB4TH',
            'dbname' => 'team_happiness',
        ];

        try {
            // charset: explicit, not the driver's default (PHP 7's was latin1: the text was stored double-encoded)
            $pdo = new PDO('mysql:host=' . $db['host'] . ';port=' . $db['port'] . ';dbname=' . $db['dbname'] . ';charset=utf8mb4',
                $db['user'], $db['pass']);
        } catch (\PDOException $e) {
            trigger_error($e->getMessage(). '. host=' . $db['host'], E_USER_WARNING);
            throw $e;
        }

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

}
