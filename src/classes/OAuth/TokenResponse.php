<?php
/**
 * Class TokenResponse
 *
 * @package OAuth
 */

declare(strict_types=1);

namespace OAuth;

use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\ResponseTypes\BearerTokenResponse;

/**
 * Class TokenResponse
 *
 * The token endpoint's response (league's), and a refresh token kept: the one the client sent, returned as is
 * ({@see PersistentRefreshTokenGrant})
 *
 * @package OAuth
 */
final class TokenResponse extends BearerTokenResponse
{

    /** @var string|null The refresh token sent, returned unchanged */
    private ?string $keptRefreshToken = null;

    /**
     * @param string $refreshToken As the client sent it
     */
    public function keepRefreshToken(#[\SensitiveParameter] string $refreshToken): void
    {
        $this->keptRefreshToken = $refreshToken;
    }

    /**
     * @inheritDoc
     */
    protected function getExtraParams(#[\SensitiveParameter] AccessTokenEntityInterface $accessToken): array
    {
        //--- No new refresh token set in this case: nothing of league's to override
        return $this->keptRefreshToken === null ? [] : ['refresh_token' => $this->keptRefreshToken];
    }

}
