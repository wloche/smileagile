<?php
/**
 * Class AccessToken
 *
 * @package OAuth\Entities
 */

declare(strict_types=1);

namespace OAuth\Entities;

use DateTimeImmutable;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\Traits\AccessTokenTrait;
use League\OAuth2\Server\Entities\Traits\EntityTrait;
use League\OAuth2\Server\Entities\Traits\TokenEntityTrait;

/**
 * Class AccessToken
 *
 * A JWT signed with the private key ({@see \OAuth\Keys}); its subject is the consent (api_token_id). Issued for the MCP
 * server (RFC 8707, RFC 9068): its issuer is the authorization server, its audience `/mcp`, its client in `client_id`
 * (league puts the client in the audience)
 *
 * @package OAuth\Entities
 */
class AccessToken implements AccessTokenEntityInterface
{
    use AccessTokenTrait;
    use EntityTrait;
    use TokenEntityTrait;

    /** The claim of the client, the audience being the MCP server (RFC 9068) */
    public const string CLAIM_CLIENT_ID = 'client_id';

    /**
     * @param string $issuer The authorization server's, its metadata's `issuer` (f.e. https://www.smileagile.io)
     */
    public function __construct(private readonly string $issuer)
    {
    }

    /**
     * The MCP server's address, the tokens' audience: the protected resource metadata's `resource`
     *
     * @param string $issuer
     *
     * @return string
     */
    public static function audience(string $issuer): string
    {
        return $issuer . '/mcp';
    }

    /**
     * The JWT, as league's, with the issuer, the MCP server as its audience and the client in its own claim
     *
     * @return string
     */
    public function toString(): string
    {
        $this->initJwtConfiguration();

        return $this->jwtConfiguration->builder()
            ->issuedBy($this->issuer)
            ->permittedFor(self::audience($this->issuer))
            ->identifiedBy($this->getIdentifier())
            ->issuedAt(new DateTimeImmutable())
            ->canOnlyBeUsedAfter(new DateTimeImmutable())
            ->expiresAt($this->getExpiryDateTime())
            ->relatedTo($this->getSubjectIdentifier())
            ->withClaim(self::CLAIM_CLIENT_ID, $this->getClient()->getIdentifier())
            ->withClaim('scopes', $this->getScopes())
            ->getToken($this->jwtConfiguration->signer(), $this->jwtConfiguration->signingKey())
            ->toString();
    }
}
