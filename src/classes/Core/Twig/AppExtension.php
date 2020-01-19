<?php
/**
 * Class AppTwigExtension
 *
 * @package Core
 */

namespace Core\Twig;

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

    /**
     * Return the filters to make visible withing the Twig templates
     *
     * @return array
     */
    public function getFilters(): array
    {
        return [];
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
     * - @uses currentLocale()
     * - @uses aclPermission()
     * - @uses isLogged()
     * - @uses isGranted()
     *
     * @return array
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('serviceVersion',    [$this, 'serviceVersion']),
            new TwigFunction('serviceName',       [$this, 'serviceName']),
            new TwigFunction('adminName',         [$this, 'adminName']),
            new TwigFunction('adminEmail',        [$this, 'adminEmail']),
            new TwigFunction('adminEmailSubject', [$this, 'adminEmailSubject']),
            new TwigFunction('currentLocale',     [$this, 'currentLocale']),
            new TwigFunction('aclPermission',     [$this, 'aclPermission']),
            new TwigFunction('isLogged',          [$this, 'isLogged']),
            new TwigFunction('isGranted',         [$this, 'isGranted']),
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
     */
    public function aclPermission(): string
    {
        return AclMiddleware::getPermission();
    }

    /**
     * Return whether the the current user is logged
     *
     * @return bool
     *
     * @todo Implement Acl check
     */
    public function isLogged(): bool
    {
        return AclMiddleware::isLogged();
    }

    /**
     * Return whether the the current user is granted
     *
     * @param string $permission Permission
     *
     * @return bool
     *
     * @todo Implement Acl check
     */
    public function isGranted($permission): bool
    {
        return true;
    }

}