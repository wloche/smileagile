<?php
/**
 * Class AccessToken
 *
 * @package OAuth\Entities
 */

declare(strict_types=1);

namespace OAuth\Entities;

use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\Traits\AccessTokenTrait;
use League\OAuth2\Server\Entities\Traits\EntityTrait;
use League\OAuth2\Server\Entities\Traits\TokenEntityTrait;

/**
 * Class AccessToken
 *
 * A JWT signed with the private key ({@see \OAuth\Keys}); its subject is the consent (api_token_id).
 *
 * @package OAuth\Entities
 */
class AccessToken implements AccessTokenEntityInterface
{
    use AccessTokenTrait;
    use EntityTrait;
    use TokenEntityTrait;
}
