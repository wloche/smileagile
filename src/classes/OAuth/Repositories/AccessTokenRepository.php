<?php
/**
 * Class AccessTokenRepository
 *
 * @package OAuth\Repositories
 */

declare(strict_types=1);

namespace OAuth\Repositories;

use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Repositories\AccessTokenRepositoryInterface;
use OAuth\Entities\AccessToken;

/**
 * Class AccessTokenRepository
 *
 * The access tokens (`oauth_access_token`): revoked with their consent.
 *
 * @package OAuth\Repositories
 */
class AccessTokenRepository extends Repository implements AccessTokenRepositoryInterface
{

    /** @inheritDoc */
    public function getNewToken(ClientEntityInterface $clientEntity, array $scopes, string|null $userIdentifier = null): AccessTokenEntityInterface
    {
        $token = new AccessToken();
        $token->setClient($clientEntity);
        foreach ($scopes as $scope) {
            $token->addScope($scope);
        }
        if ($userIdentifier !== null) {
            $token->setUserIdentifier($userIdentifier);
        }

        return $token;
    }

    /** @inheritDoc */
    public function persistNewAccessToken(AccessTokenEntityInterface $accessTokenEntity): void
    {
        $this->db->prepare('insert into oauth_access_token (identifier, api_token_id, expires_on) values (:identifier, :api_token_id, :expires_on)')
            ->execute([
                'identifier'   => $accessTokenEntity->getIdentifier(),
                'api_token_id' => (int) $accessTokenEntity->getUserIdentifier(),
                'expires_on'   => self::utc($accessTokenEntity->getExpiryDateTime()),
            ]);
    }

    /** @inheritDoc */
    public function revokeAccessToken(string $tokenId): void
    {
        $this->revoke('oauth_access_token', $tokenId);
    }

    /** @inheritDoc */
    public function isAccessTokenRevoked(string $tokenId): bool
    {
        return $this->isRevoked('oauth_access_token', $tokenId);
    }

}
