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
use League\OAuth2\Server\ResourceServer;
use PDO;

/**
 * Class Server
 *
 * The OAuth 2.1 servers, with league/oauth2-server:
 * - authorization server: authorization code with PKCE (required for the public clients), refresh token rotated for the
 *   public clients, kept for the ones with a secret ({@see PersistentRefreshTokenGrant})
 * - resource server: checks the access tokens sent to /mcp, issued for it ({@see AccessTokenValidator})
 *
 * @package OAuth
 */
final class Server
{

    /** Lifetime of an authorization code */
    public const string AUTH_CODE_TTL = 'PT10M';
    /** Lifetime of an access token */
    public const string ACCESS_TOKEN_TTL = 'PT1H';
    /** Lifetime of a refresh token: single use (a public client), or extended on each refresh (a client with a secret) */
    public const string REFRESH_TOKEN_TTL = 'P30D';

    /**
     * The authorization server
     *
     * @param PDO $db
     * @param string $issuer The authorization server's, the access tokens' issuer (f.e. https://www.smileagile.io)
     * @param string|null $ip The requester's: the client metadata documents' fetch limit
     * @param string|null $redirectUri The authorization request's: on localhost, any port
     *
     * @return AuthorizationServer
     *
     * @throws \Core\Exception\Env
     */
    public static function authorization(PDO $db, string $issuer, ?string $ip = null, ?string $redirectUri = null): AuthorizationServer
    {
        $server = new AuthorizationServer(
            new Repositories\ClientRepository($db, $ip, redirectUri: $redirectUri),
            new Repositories\AccessTokenRepository($db, $issuer),
            new Repositories\ScopeRepository($db),
            new CryptKey(Keys::privateKey(), null, false),
            Keys::encryptionKey(),
            new TokenResponse()
        );
        $server->setDefaultScope(\ApiTokens\Entity::SCOPE_READ);

        $authCode = new AuthCodeGrant(
            new Repositories\AuthCodeRepository($db),
            new Repositories\RefreshTokenRepository($db),
            new DateInterval(self::AUTH_CODE_TTL)
        );
        $authCode->setRefreshTokenTTL(new DateInterval(self::REFRESH_TOKEN_TTL));
        $server->enableGrantType($authCode, new DateInterval(self::ACCESS_TOKEN_TTL));

        $refresh = new PersistentRefreshTokenGrant(new Repositories\RefreshTokenRepository($db));
        $refresh->setRefreshTokenTTL(new DateInterval(self::REFRESH_TOKEN_TTL));
        $server->enableGrantType($refresh, new DateInterval(self::ACCESS_TOKEN_TTL));

        return $server;
    }

    /**
     * The resource server, for /mcp
     *
     * @param PDO $db
     * @param string $issuer The authorization server's, the one the tokens must name
     *
     * @return ResourceServer
     *
     * @throws \Core\Exception\Env
     */
    public static function resource(PDO $db, string $issuer): ResourceServer
    {
        $tokens = new Repositories\AccessTokenRepository($db);

        return new ResourceServer($tokens, new CryptKey(Keys::publicKey(), null, false), new AccessTokenValidator($tokens, $issuer));
    }

}
