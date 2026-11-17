<?php
/**
 * Class AppTwigExtension
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core\Twig;

use Core\Exception;
use Core\Exception\Runtime;
use Core\Image;
use Core\Settings;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Auth\AclMiddleware;
use Core\Env;
use Core\Locale;

/**
 * Class AppTwigExtension
 *
 * @package Core
 */
class AppExtension extends AbstractExtension
{
    /** The access control: null outside a request (f.e. the emails, the scripts) */
    private ?AclMiddleware $aclMiddleware;

    /**
     * AppExtension constructor.
     * @param AclMiddleware|null $aclMiddleware
     */
    public function __construct(?AclMiddleware $aclMiddleware = null)
    {
        $this->aclMiddleware = $aclMiddleware;
    }

    /**
     * Return the filters to make visible withing the Twig templates
     *
     * Add these filters:
     * - long_date: a date in words, in the current language ({@see Locale::longDate()})
     *
     * @return \Twig\TwigFilter[]
     */
    public function getFilters(): array
    {
        return [
            new \Twig\TwigFilter('long_date', [Locale::class, 'longDate']),
        ];
    }

    /**
     * Return the functions to make visible withing the Twig templates
     *
     * Add these functions:
     * - @uses serviceVersion()
     * - @uses serviceName()
     * - @uses adminName()
     * - @uses adminEmail()
     * - @uses adminEmailSubject()
     * - @uses supportEmail()
     * - @uses feedbackEmail()
     * - @uses currentLocale()
     * - @uses aclPermission()
     * - @uses isLogged()
     * - @uses hasRole()
     * - @uses isMSIE()
     * - @uses isUnderMaintenance()
     * - @uses getTheme()
     * - @uses defaultOgImage()
     *
     * @return TwigFunction[]
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('serviceVersion',     [$this, 'serviceVersion']),
            new TwigFunction('serviceName',        [$this, 'serviceName']),
            new TwigFunction('adminName',          [$this, 'adminName']),
            new TwigFunction('adminEmail',         [$this, 'adminEmail']),
            new TwigFunction('adminEmailSubject',  [$this, 'adminEmailSubject']),
            new TwigFunction('supportEmail',       [$this, 'supportEmail']),
            new TwigFunction('feedbackEmail',      [$this, 'feedbackEmail']),
            new TwigFunction('currentLocale',      [$this, 'currentLocale']),
            new TwigFunction('aclPermission',      [$this, 'aclPermission']),
            new TwigFunction('isLogged',           [$this, 'isLogged']),
            new TwigFunction('hasRole',            [$this, 'hasRole']),
            new TwigFunction('isMSIE',             [$this, 'isMSIE']),
            new TwigFunction('isUnderMaintenance', [$this, 'isUnderMaintenance']),
            new TwigFunction('getTheme',           [$this, 'getTheme']),
            new TwigFunction('defaultOgImage',     [$this, 'defaultOgImage']),
        ];
    }

    /**
     * Return the Version of the Service
     *
     * @return string
     */
    public function serviceVersion(): string
    {
        return Env::getVersion();
    }

    /**
     * Return the Name of the Service
     *
     * @return string
     */
    public function serviceName(): string
    {
        return Env::getName();
    }

    /**
     * Return the Name of the Admin
     *
     * @return string
     */
    public function adminName(): string
    {
        return Env::getAdminName();
    }

    /**
     * Return the Email of the Admin
     *
     * @return string
     */
    public function adminEmail(): string
    {
        return Env::getAdminEmail();
    }

    /**
     * Return the Subject to put on the email to the Admin
     *
     * @return string
     */
    public function adminEmailSubject(): string
    {
        return Env::getAdminEmailSubject();
    }

    /**
     * Return the support's email: the bug reports ("Report an issue")
     *
     * @return string
     */
    public function supportEmail(): string
    {
        return Env::getSupportEmail();
    }

    /**
     * Return the feedback's email: the general feedback, the ideas ("Contact me")
     *
     * @return string
     */
    public function feedbackEmail(): string
    {
        return Env::getFeedbackEmail();
    }

    /**
     * Return the current locale
     *
     * @return string
     */
    public function currentLocale(): string
    {
        return Locale::getHtmlLocale();
    }

    /**
     * Return the current permission
     *
     * @return string
     * @throws Runtime
     */
    public function aclPermission(): string
    {
        if ($this->aclMiddleware === null) {
            throw new Runtime(__METHOD__ . '(): Cannot be called when aclMiddleware is not set');
        }
        return $this->aclMiddleware->getPermission();
    }

    /**
     * Return whether the the current user is logged
     *
     * @return bool
     * @throws Runtime
     *
     * @todo Implement Acl check
     */
    public function isLogged(): bool
    {
        if ($this->aclMiddleware === null) {
            throw new Runtime(__METHOD__ . '(): Cannot be called when aclMiddleware is not set');
        }
        return $this->aclMiddleware->isLogged();
    }

    /**
     * Return whether the the current user has a given role
     *
     * @param string $role Role
     * @return bool
     * @throws Runtime
     *
     * @todo Implement Acl check
     */
    public function hasRole(string $role): bool
    {
        if ($this->aclMiddleware === null) {
            throw new Runtime(__METHOD__ . '(): Cannot be called when aclMiddleware is not set');
        }
        return $this->aclMiddleware->hasRole($role);
    }

    /**
     * Check MSIE <= 11
     * Which basically means the browser is not ES6 compliant :p
     *
     * @see https://wp-mix.com/php-detect-all-versions-ie/
     * @see https://gist.github.com/douglascabral/6ee44fc02218936d32741f7c7f7f157e
     *
     * @return bool
     */
    public function isMSIE(): bool
    {
        $ua = htmlentities($_SERVER['HTTP_USER_AGENT'] ?? '', ENT_QUOTES, 'UTF-8');
        return (
            preg_match('~MSIE|Internet Explorer~i', $ua)
            || (strpos($ua, 'Trident/7.0') !== false && strpos($ua, 'rv:11.0') !== false)
        );
    }

    /**
     * Check if the service is under maintenance
     *
     * @return bool
     */
    public function isUnderMaintenance(): bool
    {
        return Settings::isUnderMaintenance();
    }

    /**
     * Get the theme the user chose (the theme cookie)
     *
     * @return string "dark"|"light", "" when none: the system's (layout.html)
     */
    public function getTheme(): string
    {
        $theme = $_COOKIE['theme'] ?? '';
        return in_array($theme, ['dark', 'light'], true) ? $theme : '';
    }

    /**
     * Get the default Open Graph image: the URL, the type and the size come from the file
     *
     * @return Image|null null when it can't be read: a page must not fail for a preview image
     * @see Env::getDefaultOgImage()
     */
    public function defaultOgImage(): ?Image
    {
        try {
            return Image::factory(Env::getDefaultOgImage(Locale::getHtmlLocale()));
        } catch (Exception $e) {
            return null;
        }
    }

}