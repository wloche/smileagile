<?php
/**
 * Class ClientMetadata
 *
 * @package OAuth
 */

declare(strict_types=1);

namespace OAuth;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Class ClientMetadata
 *
 * Client ID Metadata Documents (draft-ietf-oauth-client-id-metadata-document, the MCP specification's preferred
 * registration): a client's ID is the https URL of its metadata, fetched and checked here, instead of a registration.
 *
 * Any https URL, so the fetch is guarded (the server fetches what a request names): public addresses only, the one
 * resolved pinned for the connection (no DNS rebinding), no redirect followed, 5 KB (aborted past it) and 5 seconds at
 * most, no cookie.
 * The rate limit per IP and the cache: Repositories\ClientRepository.
 *
 * @package OAuth
 */
class ClientMetadata
{

    /** Length of a client ID URL (`oauth_client.client_id`) */
    public const int MAX_URL_LENGTH = 255;
    /** Size of a document, in bytes (the draft's recommendation) */
    public const int MAX_SIZE = 5120;
    /** Seconds to fetch a document */
    public const int TIMEOUT = 5;
    /** Seconds a document is kept, whatever its Cache-Control says: at least an hour (Antigravity's says 0), a day at most */
    public const int MIN_CACHE = 3600;
    public const int MAX_CACHE = 86400;

    /** @var \Closure(string): string[] The host's addresses */
    private readonly \Closure $resolver;

    /**
     * @param ClientInterface|null $http The HTTP client (tests: a mock)
     * @param \Closure|null $resolver The host's addresses (tests: fixed ones); DNS by default
     */
    public function __construct(private readonly ?ClientInterface $http = null, ?\Closure $resolver = null)
    {
        $this->resolver = $resolver ?? self::resolve(...);
    }

    /**
     * Is a client ID a metadata document's URL: the registered clients' IDs are hexadecimal, never a URL
     *
     * @param string $clientId
     *
     * @return bool
     */
    public static function isUrl(string $clientId): bool
    {
        return str_starts_with($clientId, 'https://');
    }

    /**
     * A client ID URL's form (the draft, 3): https, a host, a path other than /, no dot segment, no user, no fragment
     *
     * @param string $url
     *
     * @return string|null Why it's refused; null: valid
     */
    public static function urlError(string $url): ?string
    {
        if (strlen($url) > self::MAX_URL_LENGTH) {
            return 'The client ID URL is longer than ' . self::MAX_URL_LENGTH . ' characters';
        }
        $parts = parse_url($url);
        if ($parts === false || strtolower($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            return 'The client ID must be an https URL';
        }
        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            return 'The client ID URL can\'t have a user, a password nor a fragment';
        }
        $path = $parts['path'] ?? '';
        if ($path === '' || $path === '/' || preg_match('#(^|/)\.{1,2}(/|$)#', $path)) {
            return 'The client ID URL needs a path, without "." nor ".." segments';
        }

        return null;
    }

    /**
     * Fetch a client's metadata document, then check it
     *
     * @param string $url The client ID
     *
     * @return array{name: string, redirect_uris: string[], max_age: int} The client, and how long to keep it (seconds)
     *
     * @throws ClientMetadataException
     */
    public function fetch(string $url): array
    {
        $error = self::urlError($url);
        if ($error !== null) {
            throw new ClientMetadataException($error);
        }

        //--- Public addresses only: every one the host resolves to (RFC 6890's special-use refused), the first pinned
        $host = (string) parse_url($url, PHP_URL_HOST);
        $port = (int) (parse_url($url, PHP_URL_PORT) ?? 443);
        $addresses = ($this->resolver)(trim($host, '[]'));
        if (!$addresses) {
            throw new ClientMetadataException("The client ID's host doesn't resolve", true);
        }
        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false) {
                throw new ClientMetadataException("The client ID's host isn't a public address");
            }
        }

        $tooLarge = false;
        try {
            //--- curl (not streamed: Guzzle's stream handler can't pin an address); aborted past the size
            $response = ($this->http ?? new Client())->request('GET', $url, [
                'headers'         => ['Accept' => 'application/json', 'User-Agent' => 'SmileAgile-OAuth'],
                'allow_redirects' => false,
                'http_errors'     => false,
                'protocols'       => ['https'],
                'timeout'         => self::TIMEOUT,
                'connect_timeout' => self::TIMEOUT,
                'progress'        => static function (int $expected, int $downloaded) use (&$tooLarge): bool {
                    return $tooLarge = $expected > self::MAX_SIZE || $downloaded > self::MAX_SIZE;
                },
                'curl'            => [
                    CURLOPT_RESOLVE => [$host . ':' . $port . ':' . (str_contains($addresses[0], ':') ? '[' . $addresses[0] . ']' : $addresses[0])],
                ],
            ]);
            $body = (string) $response->getBody();
        } catch (GuzzleException $e) {
            if ($tooLarge) {
                throw new ClientMetadataException('The client metadata document is larger than ' . self::MAX_SIZE . ' bytes', false, $e);
            }
            throw new ClientMetadataException('The client metadata document could not be fetched', true, $e);
        }

        $status = $response->getStatusCode();
        if ($status !== 200) {
            //--- A server error may pass: the document kept meanwhile is used (Repositories\ClientRepository)
            throw new ClientMetadataException("The client metadata document answered $status (no redirect followed)", $status >= 500);
        }
        if (strlen($body) > self::MAX_SIZE) {
            throw new ClientMetadataException('The client metadata document is larger than ' . self::MAX_SIZE . ' bytes');
        }

        return self::check($url, json_decode($body, true)) + ['max_age' => self::maxAge($response->getHeaderLine('Cache-Control'))];
    }

    /**
     * A document's checks (the draft, 4 to 6, and the MCP specification): its client ID the URL, a name, its redirect
     * URIs (as a registration's), a public client
     *
     * @param string $url
     * @param mixed $document
     *
     * @return array{name: string, redirect_uris: string[]}
     *
     * @throws ClientMetadataException
     */
    public static function check(string $url, mixed $document): array
    {
        if (!is_array($document) || array_is_list($document)) {
            throw new ClientMetadataException('The client metadata document is not a JSON object');
        }
        //--- Compared as is, not normalized
        if (($document['client_id'] ?? null) !== $url) {
            throw new ClientMetadataException('The client metadata document\'s "client_id" is not its URL');
        }

        $name = is_string($document['client_name'] ?? null) ? trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $document['client_name'])) : '';
        if ($name === '') {
            throw new ClientMetadataException('The client metadata document has no "client_name"');
        }

        $uris = $document['redirect_uris'] ?? null;
        if (!is_array($uris) || !$uris || count($uris) > Controller::MAX_REDIRECT_URIS) {
            throw new ClientMetadataException('"redirect_uris": 1 to ' . Controller::MAX_REDIRECT_URIS . ' URIs');
        }
        foreach ($uris as $uri) {
            if (!is_string($uri) || !Controller::isValidRedirectUri($uri)) {
                throw new ClientMetadataException('Redirect URIs must be https, or http on localhost, without a fragment');
            }
        }

        //--- A public client: no secret, no authentication (none when unsaid: not RFC 7591's default)
        if (array_key_exists('client_secret', $document) || array_key_exists('client_secret_expires_at', $document)) {
            throw new ClientMetadataException('A client metadata document can\'t have a secret');
        }
        $method = $document['token_endpoint_auth_method'] ?? 'none';
        $methods = $document['token_endpoint_auth_methods_supported'] ?? [$method];
        if ($method !== 'none' || !is_array($methods) || !in_array('none', $methods, true)) {
            throw new ClientMetadataException('Only public clients: "token_endpoint_auth_method" must be "none"');
        }

        //--- Its grants and responses, as far as the server's go (the others ignored, f.e. VS Code's device code)
        $grantTypes = $document['grant_types'] ?? ['authorization_code'];
        $responseTypes = $document['response_types'] ?? ['code'];
        if (!is_array($grantTypes) || !in_array('authorization_code', $grantTypes, true)
            || !is_array($responseTypes) || !in_array('code', $responseTypes, true)) {
            throw new ClientMetadataException('The client must use the authorization code (response type "code")');
        }

        return ['name' => mb_substr($name, 0, Controller::MAX_NAME_LENGTH), 'redirect_uris' => array_values($uris)];
    }

    /**
     * How long to keep a document: its Cache-Control's max-age, between MIN_CACHE and MAX_CACHE (no-store: the least)
     *
     * @param string $cacheControl
     *
     * @return int Seconds
     */
    public static function maxAge(string $cacheControl): int
    {
        if (preg_match('/\b(no-store|no-cache)\b/i', $cacheControl)) {
            return self::MIN_CACHE;
        }
        $maxAge = preg_match('/(?<![-\w])max-age\s*=\s*(\d+)/i', $cacheControl, $match) ? (int) $match[1] : self::MAX_CACHE;

        return max(self::MIN_CACHE, min(self::MAX_CACHE, $maxAge));
    }

    /**
     * A host's addresses (IPv4 and IPv6); an address: itself
     *
     * @param string $host
     *
     * @return string[]
     */
    private static function resolve(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }
        //--- IPv4 first: the one pinned
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];
        $ipv4 = array_filter(array_map(static fn (array $record) => $record['ip'] ?? null, $records));
        $ipv6 = array_filter(array_map(static fn (array $record) => $record['ipv6'] ?? null, $records));

        return [...array_values($ipv4), ...array_values($ipv6)];
    }

}
