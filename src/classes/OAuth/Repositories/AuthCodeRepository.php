<?php
/**
 * Class AuthCodeRepository
 *
 * @package OAuth\Repositories
 */

declare(strict_types=1);

namespace OAuth\Repositories;

use League\OAuth2\Server\Entities\AuthCodeEntityInterface;
use League\OAuth2\Server\Repositories\AuthCodeRepositoryInterface;
use OAuth\Entities\AuthCode;

/**
 * Class AuthCodeRepository
 *
 * The authorization codes (`oauth_auth_code`): single use, revoked once exchanged.
 *
 * @package OAuth\Repositories
 */
class AuthCodeRepository extends Repository implements AuthCodeRepositoryInterface
{

    /** @inheritDoc */
    public function getNewAuthCode(): AuthCodeEntityInterface
    {
        return new AuthCode();
    }

    /** @inheritDoc */
    public function persistNewAuthCode(AuthCodeEntityInterface $authCodeEntity): void
    {
        $this->db->prepare('insert into oauth_auth_code (identifier, api_token_id, expires_on) values (:identifier, :api_token_id, :expires_on)')
            ->execute([
                'identifier'   => $authCodeEntity->getIdentifier(),
                'api_token_id' => (int) $authCodeEntity->getUserIdentifier(),
                'expires_on'   => self::utc($authCodeEntity->getExpiryDateTime()),
            ]);
    }

    /** @inheritDoc */
    public function revokeAuthCode(string $codeId): void
    {
        $this->revoke('oauth_auth_code', $codeId);
    }

    /** @inheritDoc */
    public function isAuthCodeRevoked(string $codeId): bool
    {
        return $this->isRevoked('oauth_auth_code', $codeId);
    }

}
