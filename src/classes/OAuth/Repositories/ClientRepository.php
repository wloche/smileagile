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
 * The clients (`oauth_client`):
 * - registered dynamically (RFC 7591): a hexadecimal ID; public (no secret), or with a secret when it asks for one
 *   (f.e. the Gemini app's connector)
 * - created by an administrator on the users page: a secret (f.e. a company's Gemini Enterprise)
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

    /** The clients created by an administrator (the users page): a secret, not registered from an address */
    private const string ADMINISTERED = 'client_secret_hash is not null and created_ip is null';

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

        $stmt = $this->db->prepare('select client_id, name, redirect_uris, metadata_expires_on <= NOW() as expired,
                client_secret_hash is not null as confidential
            from oauth_client where client_id = :client_id');
        $stmt->execute(['client_id' => $clientIdentifier]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $client = $row === false ? null
            : new Client($row['client_id'], $row['name'], json_decode($row['redirect_uris'], true), (bool) $row['confidential']);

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
        //--- Not an administrator's: created before anyone's consent
        $stmt = $this->db->prepare('delete from oauth_client where created_on < NOW() - INTERVAL ' . self::UNUSED_DAYS . ' DAY
            and not (' . self::ADMINISTERED . ')
            and not exists (select 1 from api_token where api_token.oauth_client_id = oauth_client.client_id)');
        $stmt->execute();

        return $stmt->rowCount();
    }

    /**
     * A client: known, the grant is one it supports; a public one without a secret, a confidential one with its secret
     *
     * @inheritDoc
     */
    public function validateClient(string $clientIdentifier, #[\SensitiveParameter] ?string $clientSecret, ?string $grantType): bool
    {
        $client = $this->getClientEntity($clientIdentifier);
        if (!$client instanceof Client || ($grantType !== null && !$client->supportsGrantType($grantType))) {
            return false;
        }
        if (!$client->isConfidential()) {
            //--- A public client: no secret
            return $clientSecret === null || $clientSecret === '';
        }

        //--- A confidential client: its secret (HTTP Basic or the body), against its hash
        $stmt = $this->db->prepare('select client_secret_hash from oauth_client where client_id = :client_id');
        $stmt->execute(['client_id' => $clientIdentifier]);
        $hash = $stmt->fetchColumn();

        return is_string($clientSecret) && $clientSecret !== '' && is_string($hash) && password_verify($clientSecret, $hash);
    }

    /**
     * Register a client (RFC 7591): public, or with a secret (returned this once, stored hashed) when it asks for one
     *
     * @param string $name
     * @param string[] $redirectUris
     * @param string $ip The registering address: the limit per IP, and not an administrator's client
     * @param bool $withSecret
     *
     * @return array{client_id: string, client_secret: string|null}
     *
     * @throws \Random\RandomException
     */
    public function register(string $name, array $redirectUris, string $ip, bool $withSecret = false): array
    {
        $clientId = bin2hex(random_bytes(16));
        $secret = $withSecret ? self::newSecret() : null;
        $this->db->prepare('insert into oauth_client (client_id, name, redirect_uris, client_secret_hash, secret_created_on, created_ip)
                values (:client_id, :name, :redirect_uris, :hash, if(:with_secret, NOW(), null), :ip)')
            ->execute([
                'client_id'     => $clientId,
                'name'          => $name,
                'redirect_uris' => (string) json_encode(array_values($redirectUris)),
                'hash'          => $secret === null ? null : password_hash($secret, PASSWORD_DEFAULT),
                'with_secret'   => (int) $withSecret,
                'ip'            => $ip,
            ]);

        return ['client_id' => $clientId, 'client_secret' => $secret];
    }

    /**
     * A confidential client, created by an administrator (f.e. for a company's Gemini Enterprise): its ID, its secret
     * (returned this once, stored hashed)
     *
     * @param string $name
     * @param string[] $redirectUris Checked by the caller (Controller::isValidRedirectUri())
     * @param int $createdBy The administrator
     *
     * @return array{client_id: string, client_secret: string}
     *
     * @throws \Random\RandomException
     */
    public function createConfidential(string $name, array $redirectUris, int $createdBy): array
    {
        $clientId = bin2hex(random_bytes(16));
        $secret = self::newSecret();
        $this->db->prepare('insert into oauth_client (client_id, name, redirect_uris, client_secret_hash, secret_created_on, created_by)
                values (:client_id, :name, :redirect_uris, :hash, NOW(), :created_by)')
            ->execute([
                'client_id'     => $clientId,
                'name'          => $name,
                'redirect_uris' => (string) json_encode(array_values($redirectUris)),
                'hash'          => password_hash($secret, PASSWORD_DEFAULT),
                'created_by'    => $createdBy,
            ]);

        return ['client_id' => $clientId, 'client_secret' => $secret];
    }

    /**
     * An administrator's client's new secret (returned this once): the previous one refused at once; its consents kept
     *
     * @param string $clientId
     *
     * @return string|null Null: not an administrator's client
     *
     * @throws \Random\RandomException
     */
    public function rotateSecret(string $clientId): ?string
    {
        $secret = self::newSecret();
        $stmt = $this->db->prepare('update oauth_client set client_secret_hash = :hash, secret_created_on = NOW()
            where client_id = :client_id and ' . self::ADMINISTERED);
        $stmt->execute(['hash' => password_hash($secret, PASSWORD_DEFAULT), 'client_id' => $clientId]);

        return $stmt->rowCount() === 1 ? $secret : null;
    }

    /**
     * The administrators' clients (the users page): never their secret; their consents (the users connected) and last use
     *
     * @return list<array{client_id: string, name: string, redirect_uris: string[], secret_created_on: string|null,
     *     created_on: string, created_by: string|null, consents: int, last_used_on: string|null}>
     */
    public function listConfidential(): array
    {
        $stmt = $this->db->query("select c.client_id, c.name, c.redirect_uris, c.secret_created_on, c.created_on,
                trim(concat(u.firstname, ' ', u.lastname)) as created_by,
                count(t.api_token_id) as consents, max(t.last_used_on) as last_used_on
            from oauth_client c
            left join user u on u.user_id = c.created_by
            left join api_token t on t.oauth_client_id = c.client_id and t.revoked_on is null
            where c.client_secret_hash is not null and c.created_ip is null
            group by c.client_id, c.name, c.redirect_uris, c.secret_created_on, c.created_on, u.firstname, u.lastname
            order by c.created_on desc");
        $clients = [];
        foreach ($stmt === false ? [] : $stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $clients[] = [
                'client_id'         => (string) $row['client_id'],
                'name'              => (string) $row['name'],
                'redirect_uris'     => (array) json_decode((string) $row['redirect_uris'], true),
                'secret_created_on' => $row['secret_created_on'],
                'created_on'        => (string) $row['created_on'],
                'created_by'        => $row['created_by'] === '' ? null : $row['created_by'],
                'consents'          => (int) $row['consents'],
                'last_used_on'      => $row['last_used_on'],
            ];
        }

        return $clients;
    }

    /**
     * An administrator's client deleted: its consents and tokens with it (the users disconnected)
     *
     * @param string $clientId
     *
     * @return bool False: not an administrator's client
     */
    public function deleteConfidential(string $clientId): bool
    {
        $stmt = $this->db->prepare('delete from oauth_client where client_id = :client_id and ' . self::ADMINISTERED);
        $stmt->execute(['client_id' => $clientId]);

        return $stmt->rowCount() === 1;
    }

    /**
     * A new secret: 32 random bytes, hexadecimal (64 characters, within bcrypt's 72)
     *
     * @return string
     *
     * @throws \Random\RandomException
     */
    private static function newSecret(): string
    {
        return bin2hex(random_bytes(32));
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
