<?php
/**
 * Class RefreshTokenRepository
 *
 * @package OAuth\Repositories
 */

declare(strict_types=1);

namespace OAuth\Repositories;

use League\OAuth2\Server\Entities\RefreshTokenEntityInterface;
use League\OAuth2\Server\Repositories\RefreshTokenRepositoryInterface;
use OAuth\Entities\RefreshToken;

/**
 * Class RefreshTokenRepository
 *
 * The refresh tokens (`oauth_refresh_token`): a public client's single use (rotated), a client with a secret's kept, its
 * expiry extended on each refresh ({@see \OAuth\PersistentRefreshTokenGrant}); revoked with their consent.
 *
 * @package OAuth\Repositories
 */
class RefreshTokenRepository extends Repository implements RefreshTokenRepositoryInterface
{

    /** @inheritDoc */
    public function getNewRefreshToken(): ?RefreshTokenEntityInterface
    {
        return new RefreshToken();
    }

    /** @inheritDoc */
    public function persistNewRefreshToken(RefreshTokenEntityInterface $refreshTokenEntity): void
    {
        $accessToken = $refreshTokenEntity->getAccessToken();
        $this->db->prepare('insert into oauth_refresh_token (identifier, access_token_identifier, api_token_id, expires_on)
                values (:identifier, :access_token_identifier, :api_token_id, :expires_on)')
            ->execute([
                'identifier'              => $refreshTokenEntity->getIdentifier(),
                'access_token_identifier' => $accessToken->getIdentifier(),
                'api_token_id'            => (int) $accessToken->getUserIdentifier(),
                'expires_on'              => self::utc($refreshTokenEntity->getExpiryDateTime()),
            ]);
    }

    /** @inheritDoc */
    public function revokeRefreshToken(string $tokenId): void
    {
        $this->revoke('oauth_refresh_token', $tokenId);
    }

    /** @inheritDoc */
    public function isRefreshTokenRevoked(string $tokenId): bool
    {
        return $this->isRevoked('oauth_refresh_token', $tokenId);
    }

    /**
     * A kept refresh token's latest access token, if it hasn't expired (its stored expiry: extended on each refresh)
     *
     * @param string $tokenId
     *
     * @return string|null
     */
    public function activeAccessToken(string $tokenId): ?string
    {
        $stmt = $this->db->prepare('select access_token_identifier from oauth_refresh_token
            where identifier = :identifier and expires_on > NOW()');
        $stmt->execute(['identifier' => $tokenId]);
        $accessTokenId = $stmt->fetchColumn();

        return is_string($accessTokenId) ? $accessTokenId : null;
    }

    /**
     * A kept refresh token refreshed: its new access token, its expiry extended
     *
     * @param string $tokenId
     * @param string $accessTokenId
     * @param \DateTimeImmutable $expiry
     */
    public function extend(string $tokenId, string $accessTokenId, \DateTimeImmutable $expiry): void
    {
        $this->db->prepare('update oauth_refresh_token set access_token_identifier = :access_token_identifier, expires_on = :expires_on
                where identifier = :identifier')
            ->execute(['identifier' => $tokenId, 'access_token_identifier' => $accessTokenId, 'expires_on' => self::utc($expiry)]);
    }

}
