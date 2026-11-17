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
 * The refresh tokens (`oauth_refresh_token`): single use (rotated), revoked with their consent.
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

}
