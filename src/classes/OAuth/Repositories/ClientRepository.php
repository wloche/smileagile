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
use OAuth\ClientMetadata;
use OAuth\ClientMetadataException;
use OAuth\Controller;
use OAuth\Entities\Client;
use PDO;

/**
 * Class ClientRepository
 *
 * The clients (`oauth_client`), public, no secret:
 * - registered dynamically (RFC 7591): a hexadecimal ID
 * - or a Client ID Metadata Document: the ID is its https URL, fetched (OAuth\ClientMetadata), then kept in its row
 *   until it expires: one row per client; fetched again after, the one kept used meanwhile if the fetch fails for a
 *   while (the draft, 6.2). The fetches limited per IP, as the registrations (a request makes the server fetch a URL)
 *
 * @package OAuth\Repositories
 */
class ClientRepository extends Repository implements ClientRepositoryInterface
{

    /** Days a client without any consent is kept: removed at a registration after (Antigravity registered one per session) */
    public const int UNUSED_DAYS = 7;

    /** @var array<string, Client|null> The clients met in this request: a document fetched once */
    private array $loaded = [];

    /**
     * @param PDO $db
     * @param string|null $ip The requester's: the fetches' rate limit
     * @param ClientMetadata|null $metadata The documents' fetch (tests: a mock)
     * @param string|null $redirectUri The authorization request's: on localhost, its port allowed (Client::allowLocalhostPort)
     */
    public function __construct(
        PDO $db,
        private readonly ?string $ip = null,
        private readonly ?ClientMetadata $metadata = null,
        private readonly ?string $redirectUri = null
    ) {
        parent::__construct($db);
    }

    /** @inheritDoc */
    public function getClientEntity(string $clientIdentifier): ?ClientEntityInterface
    {
        if (array_key_exists($clientIdentifier, $this->loaded)) {
            return $this->loaded[$clientIdentifier];
        }

        $stmt = $this->db->prepare('select client_id, name, redirect_uris, metadata_expires_on <= NOW() as expired
            from oauth_client where client_id = :client_id');
        $stmt->execute(['client_id' => $clientIdentifier]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $client = $row === false ? null : new Client($row['client_id'], $row['name'], json_decode($row['redirect_uris'], true));

        //--- A metadata document's: fetched when unknown or expired
        if (ClientMetadata::isUrl($clientIdentifier) && ($client === null || $row['expired'])) {
            $client = $this->fetchClient($clientIdentifier, $client);
        }
        $client?->allowLocalhostPort($this->redirectUri);

        return $this->loaded[$clientIdentifier] = $client;
    }

    /**
     * A metadata document's client: fetched, kept in its row; failed for a while (unreachable, a server error, the
     * rate limit), the one kept so far
     *
     * @param string $url
     * @param Client|null $kept
     *
     * @return Client|null
     */
    private function fetchClient(string $url, ?Client $kept): ?Client
    {
        if ($this->countRecentFetches() >= (\Core\Request::ipInRange($this->ip, Controller::ANTHROPIC_RANGE)
                ? Controller::MAX_ANTHROPIC_REGISTRATIONS_PER_HOUR : Controller::MAX_REGISTRATIONS_PER_HOUR)) {
            return $kept;
        }
        $this->db->prepare('delete from oauth_client_fetch where fetched_on < NOW() - INTERVAL 1 DAY')->execute();
        $this->db->prepare('insert into oauth_client_fetch (client_id, ip) values (:client_id, :ip)')
            ->execute(['client_id' => $url, 'ip' => $this->ip]);

        try {
            $document = ($this->metadata ?? new ClientMetadata())->fetch($url);
        } catch (ClientMetadataException $e) {
            error_log("OAuth client metadata refused, $url: " . $e->getMessage());

            return $e->transient ? $kept : null;
        }

        $this->db->prepare('insert into oauth_client (client_id, name, redirect_uris, created_ip, metadata_expires_on)
                values (:client_id, :name, :redirect_uris, :ip, NOW() + INTERVAL :max_age SECOND)
                on duplicate key update name = values(name), redirect_uris = values(redirect_uris),
                    metadata_expires_on = values(metadata_expires_on)')
            ->execute([
                'client_id'     => $url,
                'name'          => $document['name'],
                'redirect_uris' => (string) json_encode($document['redirect_uris']),
                'ip'            => $this->ip,
                'max_age'       => $document['max_age'],
            ]);

        return new Client($url, $document['name'], $document['redirect_uris']);
    }

    /**
     * Metadata documents fetched for the IP in the last hour (Anthropic's range: all its addresses together)
     *
     * @return int
     */
    private function countRecentFetches(): int
    {
        if (\Core\Request::ipInRange($this->ip, Controller::ANTHROPIC_RANGE)) {
            [$first, $last] = \Core\Request::ipv4Range(Controller::ANTHROPIC_RANGE);
            $stmt = $this->db->prepare('select count(*) from oauth_client_fetch where inet_aton(ip) between :first and :last and fetched_on > NOW() - INTERVAL 1 HOUR');
            $stmt->execute(['first' => $first, 'last' => $last]);
        } else {
            $stmt = $this->db->prepare('select count(*) from oauth_client_fetch where ip <=> :ip and fetched_on > NOW() - INTERVAL 1 HOUR');
            $stmt->execute(['ip' => $this->ip]);
        }

        return (int) $stmt->fetchColumn();
    }

    /**
     * Remove the clients never used: older than UNUSED_DAYS, without any consent (an `api_token`, even revoked or
     * expired: its client kept with it)
     *
     * @return int The clients removed
     */
    public function deleteUnused(): int
    {
        $stmt = $this->db->prepare('delete from oauth_client where created_on < NOW() - INTERVAL ' . self::UNUSED_DAYS . ' DAY
            and not exists (select 1 from api_token where api_token.oauth_client_id = oauth_client.client_id)');
        $stmt->execute();

        return $stmt->rowCount();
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
