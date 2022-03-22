<?php
/**
 * Class Rules
 *
 * @package Ownership
 */
declare(strict_types=1);

namespace Ownership;

/**
 * Class Rules
 *
 * @package Ownership
 *
 * @todo Wil: Write UT
 */
class Rules
{

    /** @var string[] Restricted Domain Name for co-ownership */
    protected const RESTRICTED_DOMAIN_NAMES = [
        '@me.',
        '@icloud.',
        '@gmail.',
        '@hotmail.',
        '@outlook.',
        '@live.',
        '@zoho.com',
        '@yahoo.',
        '@aol.'
    ];

    /**
     * Get Restricted Domain Name for co-ownership
     * @return string[]
     */
    public static function getRestrictedDomainNames(): array
    {
        return static::RESTRICTED_DOMAIN_NAMES;
    }

    /**
     * Is a Domain Name restricted for co-ownership?
     * @param string $domainName Domain Name
     * @return bool
     */
    public static function isRestrictedDomainNames(string $domainName): bool
    {
        foreach (static::RESTRICTED_DOMAIN_NAMES as $name) {
            if (stripos($domainName, $name) !== false) {
                return true;
            }
        }
        return false;
    }

}