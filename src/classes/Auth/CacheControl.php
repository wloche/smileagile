<?php
/**
 * Class CacheControl
 *
 * @package Auth
 */

declare(strict_types=1);

namespace Auth;

/**
 * Class CacheControl
 *
 * Values of the `Cache-Control` header.
 * The lifetime belongs in `Cache-Control: max-age=N`: `max-age` is not an HTTP header by itself
 *
 * @package Auth
 */
final class CacheControl
{
    /** Per-user content: neither stored by browsers nor by shared caches (CDN) */
    public const string PRIVATE_NO_STORE = 'private, no-store';

    /** Stored, but checked again each time: f.e. a redirect a release changes (/skills.zip) */
    public const string NO_CACHE = 'no-cache';

    /**
     * Content that anybody can store, browsers and shared caches (CDN) for $maxAge seconds
     *
     * @param int $maxAge Seconds, a negative value is 0
     * @return string
     */
    public static function public(int $maxAge): string
    {
        return 'public, max-age=' . max(0, $maxAge);
    }
}
