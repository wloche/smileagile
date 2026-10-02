<?php
/**
 * Class Scope
 *
 * @package OAuth\Entities
 */

namespace OAuth\Entities;

use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Entities\Traits\EntityTrait;
use League\OAuth2\Server\Entities\Traits\ScopeTrait;

/**
 * Class Scope
 *
 * `read` or `write`, as the personal access tokens' scopes (\ApiTokens\Entity::SCOPES).
 *
 * @package OAuth\Entities
 */
class Scope implements ScopeEntityInterface
{
    use EntityTrait;
    use ScopeTrait;

    /**
     * @param string $identifier
     */
    public function __construct(string $identifier)
    {
        $this->setIdentifier($identifier);
    }
}
