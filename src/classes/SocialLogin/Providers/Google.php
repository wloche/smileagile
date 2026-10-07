<?php
/**
 * Class Google
 *
 * @package SocialLogin\Providers
 */
declare(strict_types=1);

namespace SocialLogin\Providers;

use SocialLogin\Provider;

/**
 * Class Google
 *
 * Google accounts (Gmail, Google Workspace): an OAuth client of type "Web application" in Google Cloud, its ID and
 * secret in `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` (see aws-deployment.md).
 *
 * @see https://developers.google.com/identity/openid-connect/openid-connect
 * @see https://accounts.google.com/.well-known/openid-configuration
 *
 * @package SocialLogin\Providers
 */
class Google extends Provider
{

    /** @var string Environment variable of the client ID */
    public const ENV_CLIENT_ID = 'GOOGLE_CLIENT_ID';
    /** @var string Environment variable of the client secret */
    public const ENV_CLIENT_SECRET = 'GOOGLE_CLIENT_SECRET';

    /** @inheritDoc */
    public function getName(): string
    {
        return 'google';
    }

    /** @inheritDoc */
    public function getLabel(): string
    {
        return 'Google';
    }

    /** @inheritDoc */
    public function isConfigured(): bool
    {
        return $this->getMissingSettings() === [];
    }

    /**
     * The client ID or the client secret not set: Google is not offered
     *
     * @inheritDoc
     */
    public function getMissingSettings(): array
    {
        return array_keys(array_filter([
            self::ENV_CLIENT_ID     => $this->getClientId() === '',
            self::ENV_CLIENT_SECRET => $this->getClientSecret() === '',
        ]));
    }

    /** @inheritDoc */
    public function getClientId(): string
    {
        return trim((string) getenv(self::ENV_CLIENT_ID));
    }

    /** @inheritDoc */
    public function getClientSecret(): string
    {
        return trim((string) getenv(self::ENV_CLIENT_SECRET));
    }

    /** @inheritDoc */
    public function getAuthorizationEndpoint(string $baseUrl): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth';
    }

    /** @inheritDoc */
    public function getTokenEndpoint(): string
    {
        return 'https://oauth2.googleapis.com/token';
    }

    /** @inheritDoc */
    public function getJwksUri(): string
    {
        return 'https://www.googleapis.com/oauth2/v3/certs';
    }

    /** @inheritDoc */
    public function getIssuers(): array
    {
        return ['https://accounts.google.com', 'accounts.google.com'];
    }

    /**
     * Always let the user pick the account: a shared browser may be signed in to someone else's
     *
     * @inheritDoc
     */
    public function getAuthorizationParams(): array
    {
        return ['prompt' => 'select_account'];
    }

}
