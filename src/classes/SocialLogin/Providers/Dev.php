<?php
/**
 * Class Dev
 *
 * @package SocialLogin\Providers
 */
declare(strict_types=1);

namespace SocialLogin\Providers;

use Core\Env;
use SocialLogin\Provider;

/**
 * Class Dev
 *
 * A fake OpenID Connect provider, DEV only ({@see \DevTools\OidcViewsController}, {@see \DevTools\OidcApiController}):
 * the whole social login flow without a real provider, for the integration tests and to try it locally. Never offered
 * outside DEV.
 *
 * The browser goes to this site's URL (f.e. `localhost:8080`); this server calls itself inside the container.
 *
 * @package SocialLogin\Providers
 */
class Dev extends Provider
{

    /** @var string Issuer of its ID tokens */
    public const ISSUER = 'http://localhost/dev/oidc';

    /** @var string Its client ID */
    public const CLIENT_ID = 'smileagile-dev';

    /** @inheritDoc */
    public function getName(): string
    {
        return 'dev';
    }

    /** @inheritDoc */
    public function getLabel(): string
    {
        return 'Dev';
    }

    /** @inheritDoc */
    public function isConfigured(): bool
    {
        return Env::isDev();
    }

    /** @inheritDoc */
    public function getClientId(): string
    {
        return self::CLIENT_ID;
    }

    /** @inheritDoc */
    public function getClientSecret(): string
    {
        return hash_hmac('sha256', 'dev-oidc-client', Env::getJwtSecret());
    }

    /** @inheritDoc */
    public function getAuthorizationEndpoint(string $baseUrl): string
    {
        return $baseUrl . '/dev/oidc/authorize';
    }

    /** @inheritDoc */
    public function getTokenEndpoint(): string
    {
        return self::ISSUER . '/token';
    }

    /** @inheritDoc */
    public function getJwksUri(): string
    {
        return self::ISSUER . '/jwks';
    }

    /** @inheritDoc */
    public function getIssuers(): array
    {
        return [self::ISSUER];
    }

}
