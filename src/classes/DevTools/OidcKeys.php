<?php
/**
 * Class OidcKeys
 *
 * @package DevTools
 */
declare(strict_types=1);

namespace DevTools;

use Core\Env;
use Firebase\JWT\JWT;

/**
 * Class OidcKeys
 *
 * The fake OpenID Connect provider's secrets, DEV only ({@see OidcViewsController}, {@see OidcApiController}):
 * - its codes: they carry the claims, signed with the JWT secret, so nothing is stored
 * - its key pair, signing the ID tokens: generated once, in the temporary folder
 *
 * @package DevTools
 */
final class OidcKeys
{

    /** Key ID */
    public const string KID = 'dev-1';
    /** Seconds a code or an ID token is valid */
    public const int TTL = 300;

    /**
     * A code carrying the data
     *
     * @param array $data
     *
     * @return string
     *
     * @throws \Core\Exception\Env
     */
    public static function code(array $data): string
    {
        $payload = JWT::urlsafeB64Encode(json_encode(['exp' => time() + self::TTL] + $data));

        return $payload . '.' . self::sign($payload);
    }

    /**
     * The data of a code
     *
     * @param string $code
     *
     * @return array|null Null if forged or expired
     *
     * @throws \Core\Exception\Env
     */
    public static function fromCode(#[\SensitiveParameter] string $code): ?array
    {
        $parts = explode('.', $code);
        if (count($parts) !== 2 || !hash_equals(self::sign($parts[0]), $parts[1])) {
            return null;
        }
        $data = json_decode(JWT::urlsafeB64Decode($parts[0]), true);

        return is_array($data) && ($data['exp'] ?? 0) >= time() ? $data : null;
    }

    /**
     * The private key, generated once
     *
     * @return string PEM
     */
    public static function privateKey(): string
    {
        $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'smileagile-dev-oidc.pem';
        if (!is_file($file)) {
            openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]), $pem);
            file_put_contents($file, $pem, LOCK_EX);
            chmod($file, 0600);
        }

        return (string) file_get_contents($file);
    }

    /**
     * The public key, as a JWK
     *
     * @return array
     */
    public static function publicJwk(): array
    {
        $details = openssl_pkey_get_details(openssl_pkey_get_private(self::privateKey()));

        return [
            'kty' => 'RSA',
            'alg' => 'RS256',
            'use' => 'sig',
            'kid' => self::KID,
            'n'   => JWT::urlsafeB64Encode($details['rsa']['n']),
            'e'   => JWT::urlsafeB64Encode($details['rsa']['e']),
        ];
    }

    /**
     * @param string $payload
     *
     * @return string
     *
     * @throws \Core\Exception\Env
     */
    private static function sign(string $payload): string
    {
        return hash_hmac('sha256', 'dev-oidc|' . $payload, Env::getJwtSecret());
    }

}
