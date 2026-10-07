<?php
/**
 * Class Provider
 *
 * @package SocialLogin
 */
declare(strict_types=1);

namespace SocialLogin;

/**
 * Class Provider
 *
 * An OpenID Connect provider (Google...): its endpoints, its client (ID and secret, from the environment) and its
 * quirks. A provider not configured in this environment is not offered.
 *
 * @package SocialLogin
 */
abstract class Provider
{

    /**
     * Name in the URLs and in `user_identity.provider`, f.e. `google`
     *
     * @return string
     */
    abstract public function getName(): string;

    /**
     * Name shown to the users, f.e. `Google`
     *
     * @return string
     */
    abstract public function getLabel(): string;

    /**
     * Is the provider configured in this environment (its client ID and secret)?
     *
     * @return bool
     */
    abstract public function isConfigured(): bool;

    /**
     * The settings missing for this provider to be offered, f.e. its environment variables: an error to log when its
     * sign in is requested anyway
     *
     * @return string[] Empty when nothing is missing, or when not being offered is expected (f.e. a DEV only provider)
     */
    public function getMissingSettings(): array
    {
        return [];
    }

    /**
     * @return string
     */
    abstract public function getClientId(): string;

    /**
     * @return string
     */
    abstract public function getClientSecret(): string;

    /**
     * The authorization endpoint, where the browser goes
     *
     * @param string $baseUrl This site, f.e. `https://www.smileagile.io`
     *
     * @return string
     */
    abstract public function getAuthorizationEndpoint(string $baseUrl): string;

    /**
     * The token endpoint, called by this server
     *
     * @return string
     */
    abstract public function getTokenEndpoint(): string;

    /**
     * The provider's public keys (JWKS), called by this server
     *
     * @return string
     */
    abstract public function getJwksUri(): string;

    /**
     * The accepted `iss` of the ID tokens
     *
     * @return string[]
     */
    abstract public function getIssuers(): array;

    /**
     * The scopes asked for
     *
     * @return string[]
     */
    public function getScopes(): array
    {
        return ['openid', 'email', 'profile'];
    }

    /**
     * Extra parameters of the authorization request
     *
     * @return array
     */
    public function getAuthorizationParams(): array
    {
        return [];
    }

    /**
     * Does the provider assert the email belongs to the user? Only then it may sign up, or link an existing account
     *
     * @param array $claims The ID token's claims
     *
     * @return bool
     */
    public function isEmailVerified(array $claims): bool
    {
        $verified = $claims['email_verified'] ?? false;

        return $verified === true || $verified === 'true';
    }

}
