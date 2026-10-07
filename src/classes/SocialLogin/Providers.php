<?php
/**
 * Class Providers
 *
 * @package SocialLogin
 */
declare(strict_types=1);

namespace SocialLogin;

/**
 * Class Providers
 *
 * The providers offered in this environment: the configured ones only
 *
 * @package SocialLogin
 */
final class Providers
{

    /**
     * All the known providers, in their display order
     *
     * @return Provider[]
     */
    private static function all(): array
    {
        return [new Providers\Google(), new Providers\Dev()];
    }

    /**
     * The configured providers
     *
     * @return Provider[] By name
     */
    public static function configured(): array
    {
        $providers = [];
        foreach (self::all() as $provider) {
            if ($provider->isConfigured()) {
                $providers[$provider->getName()] = $provider;
            }
        }

        return $providers;
    }

    /**
     * A configured provider
     *
     * @param string $name
     *
     * @return Provider|null Null when unknown or not configured
     */
    public static function get(string $name): ?Provider
    {
        return self::configured()[$name] ?? null;
    }

    /**
     * A known provider, configured or not
     *
     * @param string $name
     *
     * @return Provider|null Null when unknown
     */
    public static function known(string $name): ?Provider
    {
        foreach (self::all() as $provider) {
            if ($provider->getName() === $name) {
                return $provider;
            }
        }

        return null;
    }

    /**
     * The label of a provider, configured or not (f.e. an identity linked before its client was removed)
     *
     * @param string $name
     *
     * @return string
     */
    public static function label(string $name): string
    {
        $provider = self::known($name);

        return $provider !== null ? $provider->getLabel() : ucfirst($name);
    }

}
