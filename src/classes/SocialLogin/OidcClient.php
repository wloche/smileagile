<?php
/**
 * Class OidcClient
 *
 * @package SocialLogin
 */
declare(strict_types=1);

namespace SocialLogin;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;

/**
 * Class OidcClient
 *
 * OpenID Connect, authorization code flow with PKCE (S256), `state` and `nonce`, for one provider:
 * - the URL of the provider's authorization page
 * - the code for an ID token (server to server, with the client secret and the PKCE verifier)
 * - the ID token validated: signature with the provider's keys (JWKS, cached), `iss`, `aud`, `exp`, `nonce`, `sub`
 *
 * Only the ID token is used, to know who signed in: the provider's access and refresh tokens are never kept.
 *
 * @package SocialLogin
 */
final class OidcClient
{

    /** Seconds the provider's keys are cached */
    public const int JWKS_TTL = 3600;
    /** Seconds of clock skew tolerated */
    public const int LEEWAY = 60;
    /** The only signing algorithm accepted */
    public const string ALGORITHM = 'RS256';

    /** @var ClientInterface */
    private $http;

    /**
     * @param Provider $provider
     * @param ClientInterface|null $http
     * @param array|null $jwks The provider's keys, f.e. in the tests: never fetched then
     */
    public function __construct(private Provider $provider, ?ClientInterface $http = null, private ?array $jwks = null)
    {
        $this->http = $http ?? new Client(['timeout' => 10, 'connect_timeout' => 5]);
    }

    /**
     * The provider's authorization page, for the transaction
     *
     * @param string $baseUrl This site
     * @param string $redirectUri The callback
     * @param Transaction $transaction
     *
     * @return string
     */
    public function getAuthorizationUrl(string $baseUrl, string $redirectUri, Transaction $transaction): string
    {
        $params = [
            'response_type'         => 'code',
            'client_id'             => $this->provider->getClientId(),
            'redirect_uri'          => $redirectUri,
            'scope'                 => implode(' ', $this->provider->getScopes()),
            'state'                 => $transaction->state,
            'nonce'                 => $transaction->nonce,
            'code_challenge'        => $transaction->getCodeChallenge(),
            'code_challenge_method' => 'S256',
        ] + $this->provider->getAuthorizationParams();

        return $this->provider->getAuthorizationEndpoint($baseUrl) . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * The code for the validated claims of the ID token
     *
     * @param string $code
     * @param string $redirectUri
     * @param Transaction $transaction
     *
     * @return array The claims
     *
     * @throws Exception FAILED
     */
    public function getClaims(#[\SensitiveParameter] string $code, string $redirectUri, Transaction $transaction): array
    {
        try {
            $response = $this->http->request('POST', $this->provider->getTokenEndpoint(), [
                'form_params' => [
                    'grant_type'    => 'authorization_code',
                    'code'          => $code,
                    'redirect_uri'  => $redirectUri,
                    'client_id'     => $this->provider->getClientId(),
                    'client_secret' => $this->provider->getClientSecret(),
                    'code_verifier' => $transaction->verifier,
                ],
                'headers'     => ['Accept' => 'application/json'],
                'http_errors' => false,
            ]);
        } catch (\GuzzleHttp\Exception\GuzzleException $e) {
            throw new Exception(Exception::FAILED, 'Token endpoint unreachable: ' . $e->getMessage(), $e);
        }

        $body = json_decode((string) $response->getBody(), true);
        if ($response->getStatusCode() !== 200 || !is_string($body['id_token'] ?? null)) {
            $error = is_array($body) ? ($body['error'] ?? '') . ' ' . ($body['error_description'] ?? '') : '';
            throw new Exception(Exception::FAILED, 'Token endpoint: HTTP ' . $response->getStatusCode() . ' ' . trim($error));
        }

        return $this->validateIdToken($body['id_token'], $transaction->nonce);
    }

    /**
     * The claims of a valid ID token
     *
     * @param string $idToken
     * @param string $nonce The transaction's
     *
     * @return array
     *
     * @throws Exception FAILED
     */
    public function validateIdToken(#[\SensitiveParameter] string $idToken, #[\SensitiveParameter] string $nonce): array
    {
        $header = json_decode(JWT::urlsafeB64Decode(explode('.', $idToken)[0]), true);
        if (($header['alg'] ?? null) !== self::ALGORITHM) {
            throw new Exception(Exception::FAILED, 'ID token: algorithm ' . json_encode($header['alg'] ?? null) . ' refused');
        }

        try {
            $payload = $this->decode($idToken, $this->getKeys());
        } catch (\UnexpectedValueException $e) {
            //--- A key unknown yet: the provider rotated its keys, fetch them again once
            if ($this->jwks !== null || !str_contains($e->getMessage(), '"kid"')) {
                throw new Exception(Exception::FAILED, 'ID token: ' . $e->getMessage(), $e);
            }
            try {
                $payload = $this->decode($idToken, $this->getKeys(true));
            } catch (\Throwable $e) {
                throw new Exception(Exception::FAILED, 'ID token: ' . $e->getMessage(), $e);
            }
        } catch (\Throwable $e) {
            throw new Exception(Exception::FAILED, 'ID token: ' . $e->getMessage(), $e);
        }

        $claims = json_decode(json_encode($payload), true);

        if (!in_array($claims['iss'] ?? null, $this->provider->getIssuers(), true)) {
            throw new Exception(Exception::FAILED, 'ID token: issuer ' . json_encode($claims['iss'] ?? null) . ' refused');
        }

        $audiences = (array) ($claims['aud'] ?? []);
        $clientId = $this->provider->getClientId();
        if (!in_array($clientId, $audiences, true) || (count($audiences) > 1 && ($claims['azp'] ?? null) !== $clientId)) {
            throw new Exception(Exception::FAILED, 'ID token: audience ' . json_encode($claims['aud'] ?? null) . ' refused');
        }

        if (!is_numeric($claims['exp'] ?? null)) {
            throw new Exception(Exception::FAILED, 'ID token: no expiration');
        }

        if (!is_string($claims['nonce'] ?? null) || !hash_equals($nonce, $claims['nonce'])) {
            throw new Exception(Exception::FAILED, 'ID token: nonce not matching');
        }

        if (!is_string($claims['sub'] ?? null) || $claims['sub'] === '' || strlen($claims['sub']) > 255) {
            throw new Exception(Exception::FAILED, 'ID token: invalid subject');
        }

        return $claims;
    }

    /**
     * Decode and verify, with the leeway (restored after: the library's setting is global)
     *
     * @param string $idToken
     * @param array $keys
     *
     * @return \stdClass
     */
    private function decode(#[\SensitiveParameter] string $idToken, array $keys): \stdClass
    {
        $leeway = JWT::$leeway;
        JWT::$leeway = self::LEEWAY;
        try {
            return JWT::decode($idToken, $keys);
        } finally {
            JWT::$leeway = $leeway;
        }
    }

    /**
     * The provider's keys: given, cached, or fetched
     *
     * @param bool $refresh Fetch them again
     *
     * @return \Firebase\JWT\Key[]
     *
     * @throws Exception FAILED
     */
    private function getKeys(bool $refresh = false): array
    {
        if ($this->jwks !== null) {
            return JWK::parseKeySet($this->jwks, self::ALGORITHM);
        }

        $cache = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'smileagile-jwks-' . $this->provider->getName() . '.json';
        if (!$refresh && is_file($cache) && filemtime($cache) > time() - self::JWKS_TTL) {
            $jwks = json_decode((string) file_get_contents($cache), true);
            if (is_array($jwks)) {
                return JWK::parseKeySet($jwks, self::ALGORITHM);
            }
        }

        try {
            $response = $this->http->request('GET', $this->provider->getJwksUri(), ['http_errors' => false]);
        } catch (\GuzzleHttp\Exception\GuzzleException $e) {
            throw new Exception(Exception::FAILED, 'JWKS unreachable: ' . $e->getMessage(), $e);
        }
        $jwks = json_decode((string) $response->getBody(), true);
        if ($response->getStatusCode() !== 200 || !is_array($jwks['keys'] ?? null)) {
            throw new Exception(Exception::FAILED, 'JWKS: HTTP ' . $response->getStatusCode());
        }

        file_put_contents($cache, json_encode($jwks), LOCK_EX);

        return JWK::parseKeySet($jwks, self::ALGORITHM);
    }

}
