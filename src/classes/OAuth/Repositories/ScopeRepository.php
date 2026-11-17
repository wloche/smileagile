<?php
/**
 * Class ScopeRepository
 *
 * @package OAuth\Repositories
 */

declare(strict_types=1);

namespace OAuth\Repositories;

use ApiTokens\Entity as ApiToken;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Repositories\ScopeRepositoryInterface;
use OAuth\Entities\Scope;

/**
 * Class ScopeRepository
 *
 * `read` and `write`. A token gets the scope of its consent, chosen by the user on the consent page.
 *
 * @package OAuth\Repositories
 */
class ScopeRepository extends Repository implements ScopeRepositoryInterface
{

    /** @inheritDoc */
    public function getScopeEntityByIdentifier(string $identifier): ?ScopeEntityInterface
    {
        return in_array($identifier, ApiToken::SCOPES, true) ? new Scope($identifier) : null;
    }

    /**
     * The scope of the consent (api_token), whatever the client asks
     *
     * @inheritDoc
     */
    public function finalizeScopes(
        array $scopes,
        string $grantType,
        ClientEntityInterface $clientEntity,
        string|null $userIdentifier = null,
        ?string $authCodeId = null
    ): array {
        if ($userIdentifier === null) {
            return $scopes;
        }

        $stmt = $this->db->prepare('select scope from api_token where api_token_id = :id');
        $stmt->execute(['id' => (int) $userIdentifier]);
        $scope = $stmt->fetchColumn();

        return $scope === false ? [] : [new Scope($scope)];
    }

}
