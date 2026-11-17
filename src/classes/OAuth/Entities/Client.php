<?php
/**
 * Class Client
 *
 * @package OAuth\Entities
 */

declare(strict_types=1);

namespace OAuth\Entities;

use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\Traits\ClientTrait;
use League\OAuth2\Server\Entities\Traits\EntityTrait;

/**
 * Class Client
 *
 * A client registered dynamically (#926): public (no secret), authorization code with PKCE only.
 *
 * @package OAuth\Entities
 */
class Client implements ClientEntityInterface
{
    use ClientTrait;
    use EntityTrait;

    /**
     * @param string $identifier
     * @param string $name
     * @param string[] $redirectUris
     */
    public function __construct(string $identifier, string $name, array $redirectUris)
    {
        $this->setIdentifier($identifier);
        $this->name = $name;
        $this->redirectUri = $redirectUris;
        $this->isConfidential = false;
    }

    /** @inheritDoc */
    public function supportsGrantType(string $grantType): bool
    {
        return in_array($grantType, ['authorization_code', 'refresh_token'], true);
    }
}
