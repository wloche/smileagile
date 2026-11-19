<?php
/**
 * Class ClientRepository
 *
 * @package OAuth\Repositories
 */

declare(strict_types=1);

namespace OAuth\Repositories;

use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;
use OAuth\Entities\Client;

/**
 * Class ClientRepository
 *
 * The clients registered dynamically (`oauth_client`): public clients, no secret.
 *
 * @package OAuth\Repositories
 */
class ClientRepository extends Repository implements ClientRepositoryInterface
{

    /** @inheritDoc */
    public function getClientEntity(string $clientIdentifier): ?ClientEntityInterface
    {
        $stmt = $this->db->prepare('select client_id, name, redirect_uris from oauth_client where client_id = :client_id');
        $stmt->execute(['client_id' => $clientIdentifier]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row === false ? null : new Client($row['client_id'], $row['name'], json_decode($row['redirect_uris'], true));
    }

    /**
     * A public client: known, without a secret, and the grant is one it supports
     *
     * @inheritDoc
     */
    public function validateClient(string $clientIdentifier, #[\SensitiveParameter] ?string $clientSecret, ?string $grantType): bool
    {
        $client = $this->getClientEntity($clientIdentifier);

        return $client instanceof Client
            && ($clientSecret === null || $clientSecret === '')
            && ($grantType === null || $client->supportsGrantType($grantType));
    }

    /**
     * Register a client
     *
     * @param string $name
     * @param string[] $redirectUris
     * @param string|null $ip
     *
     * @return string The client ID
     *
     * @throws \Random\RandomException
     */
    public function create(string $name, array $redirectUris, ?string $ip): string
    {
        $clientId = bin2hex(random_bytes(16));
        $this->db->prepare('insert into oauth_client (client_id, name, redirect_uris, created_ip) values (:client_id, :name, :redirect_uris, :ip)')
            ->execute(['client_id' => $clientId, 'name' => $name, 'redirect_uris' => (string) json_encode(array_values($redirectUris)), 'ip' => $ip]);

        return $clientId;
    }

    /**
     * Number of clients registered from an IP in the last hour
     *
     * @param string|null $ip
     *
     * @return int
     */
    public function countRecentByIp(?string $ip): int
    {
        $stmt = $this->db->prepare('select count(*) from oauth_client where created_ip <=> :ip and created_on > NOW() - INTERVAL 1 HOUR');
        $stmt->execute(['ip' => $ip]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Number of clients registered from an IPv4 range in the last hour
     *
     * @param string $cidr F.e. 160.79.104.0/21
     *
     * @return int
     */
    public function countRecentInRange(string $cidr): int
    {
        [$first, $last] = \Core\Request::ipv4Range($cidr);
        $stmt = $this->db->prepare('select count(*) from oauth_client where inet_aton(created_ip) between :first and :last and created_on > NOW() - INTERVAL 1 HOUR');
        $stmt->execute(['first' => $first, 'last' => $last]);

        return (int) $stmt->fetchColumn();
    }

}
