<?php
/**
 * Class Server
 *
 * @package OAuth
 */

declare(strict_types=1);

namespace OAuth;

use DateInterval;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\Grant\AuthCodeGrant;
use League\OAuth2\Server\Grant\RefreshTokenGrant;
use League\OAuth2\Server\ResourceServer;
use PDO;

/**
 * Class Server
 *
 * The OAuth 2.1 servers (#926), with league/oauth2-server:
 * - authorization server: authorization code with PKCE (public clients), refresh token rotated
 * - resource server: checks the access tokens sent to /mcp
 *
 * @package OAuth
 */
final class Server
{

    /** @var string Lifetime of an authorization code */
    public const AUTH_CODE_TTL = 'PT10M';
    /** @var string Lifetime of an access token */
    public const ACCESS_TOKEN_TTL = 'PT1H';
    /** @var string Lifetime of a refresh token (single use) */
    public const REFRESH_TOKEN_TTL = 'P30D';

    /**
     * The authorization server
     *
     * @param PDO $db
     *
     * @return AuthorizationServer
     *
     * @throws \Core\Exception\Env
     */
    public static function authorization(PDO $db): AuthorizationServer
    {
        $server = new AuthorizationServer(
            new Repositories\ClientRepository($db),
            new Repositories\AccessTokenRepository($db),
            new Repositories\ScopeRepository($db),
            new CryptKey(Keys::privateKey(), null, false),
            Keys::encryptionKey()
        );
        $server->setDefaultScope(\ApiTokens\Entity::SCOPE_READ);

        $authCode = new AuthCodeGrant(
            new Repositories\AuthCodeRepository($db),
            new Repositories\RefreshTokenRepository($db),
            new DateInterval(self::AUTH_CODE_TTL)
        );
        $authCode->setRefreshTokenTTL(new DateInterval(self::REFRESH_TOKEN_TTL));
        $server->enableGrantType($authCode, new DateInterval(self::ACCESS_TOKEN_TTL));

        $refresh = new RefreshTokenGrant(new Repositories\RefreshTokenRepository($db));
        $refresh->setRefreshTokenTTL(new DateInterval(self::REFRESH_TOKEN_TTL));
        $server->enableGrantType($refresh, new DateInterval(self::ACCESS_TOKEN_TTL));

        return $server;
    }

    /**
     * The resource server, for /mcp
     *
     * @param PDO $db
     *
     * @return ResourceServer
     *
     * @throws \Core\Exception\Env
     */
    public static function resource(PDO $db): ResourceServer
    {
        return new ResourceServer(new Repositories\AccessTokenRepository($db), new CryptKey(Keys::publicKey(), null, false));
    }

}
