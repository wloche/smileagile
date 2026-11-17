<?php
/**
 * Class User
 *
 * @package OAuth\Entities
 */

declare(strict_types=1);

namespace OAuth\Entities;

use League\OAuth2\Server\Entities\Traits\EntityTrait;
use League\OAuth2\Server\Entities\UserEntityInterface;

/**
 * Class User
 *
 * The "user" of the OAuth server is the consent: its `api_token` row (api_token_id), which holds the user, the scope
 * and the revocation. The codes and tokens carry it, the MCP middleware loads it.
 *
 * @package OAuth\Entities
 */
class User implements UserEntityInterface
{
    use EntityTrait;

    /**
     * @param int $apiTokenId
     */
    public function __construct(int $apiTokenId)
    {
        $this->setIdentifier((string) $apiTokenId);
    }
}
