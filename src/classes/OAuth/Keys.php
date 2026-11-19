<?php
/**
 * Class Keys
 *
 * @package OAuth
 */

declare(strict_types=1);

namespace OAuth;

use Core\Env;
use Core\Exception\Env as EnvException;

/**
 * Class Keys
 *
 * The secrets of the OAuth server, as the other secrets: environment variables, mandatory in production.
 * - `OAUTH_PRIVATE_KEY`: RSA private key signing the access tokens: **base64-encoded PEM on one line** (recommended:
 *   nothing between Elastic Beanstalk and PHP can alter it), or a PEM, `\n` accepted for the line breaks (but systemd,
 *   which hands the environment to php-fpm, turns a single `\n` into `n`: store `\\n` then)
 * - `OAUTH_ENCRYPTION_KEY`: 32 characters at least, encrypts the authorization codes and refresh tokens
 *
 * Outside production, without the variables: a private key generated once in the system temp folder, and a fixed
 * encryption key.
 *
 * @package OAuth
 */
final class Keys
{

    /** Dev private key, in the system temp folder */
    private const string DEV_PRIVATE_KEY_FILE = 'smileagile-oauth-dev.key';

    /** Dev encryption key */
    private const string DEV_ENCRYPTION_KEY = 'devOnlyOAuthEncryptionKey-NotForProduction';

    /**
     * The private key, PEM
     *
     * @return string
     *
     * @throws EnvException
     */
    public static function privateKey(): string
    {
        $key = getenv('OAUTH_PRIVATE_KEY');
        if ($key) {
            return self::parsePrivateKey($key);
        }
        if (Env::isProd()) {
            throw new EnvException('OAUTH_PRIVATE_KEY env variable is not set');
        }

        return self::devPrivateKey();
    }

    /**
     * The PEM of `OAUTH_PRIVATE_KEY`, checked: a base64-encoded PEM, or a PEM (real line breaks or `\n`)
     *
     * @param string $value
     *
     * @return string PEM
     *
     * @throws EnvException Neither format, or not a usable private key
     */
    public static function parsePrivateKey(#[\SensitiveParameter] string $value): string
    {
        $value = trim($value);

        if (str_starts_with($value, '-----BEGIN')) {
            $pem = str_replace('\n', "\n", $value);
        } else {
            $pem = base64_decode(preg_replace('/\s+/', '', $value), true);
            if ($pem === false || !str_starts_with($pem, '-----BEGIN')) {
                throw new EnvException('OAUTH_PRIVATE_KEY must be a base64-encoded PEM private key (`openssl genrsa 2048 | base64 | tr -d \'\\n\'`)');
            }
        }

        if (openssl_pkey_get_private($pem) === false) {
            //--- f.e. the line breaks lost on the way: systemd turns a single `\n` into `n`
            throw new EnvException('OAUTH_PRIVATE_KEY is not a valid RSA private key: store it base64-encoded, see aws-deployment.md 8.2');
        }

        return $pem;
    }

    /**
     * The public key, PEM, from the private key
     *
     * @return string
     *
     * @throws EnvException
     */
    public static function publicKey(): string
    {
        $details = openssl_pkey_get_details(openssl_pkey_get_private(self::privateKey()));

        return $details['key'];
    }

    /**
     * The encryption key
     *
     * @return string
     *
     * @throws EnvException
     */
    public static function encryptionKey(): string
    {
        $key = getenv('OAUTH_ENCRYPTION_KEY');
        if ($key) {
            if (strlen($key) < 32) {
                throw new EnvException('OAUTH_ENCRYPTION_KEY must have 32 characters at least');
            }
            return $key;
        }
        if (Env::isProd()) {
            throw new EnvException('OAUTH_ENCRYPTION_KEY env variable is not set');
        }

        return self::DEV_ENCRYPTION_KEY;
    }

    /**
     * Outside production: a key generated once, shared by the web server and the tests (same container)
     *
     * @return string
     */
    private static function devPrivateKey(): string
    {
        $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . self::DEV_PRIVATE_KEY_FILE;
        if (!is_file($file)) {
            openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]), $pem);
            $tmp = $file . '.' . bin2hex(random_bytes(4));
            file_put_contents($tmp, $pem);
            chmod($tmp, 0600);
            @link($tmp, $file); // Fails if another request created it meanwhile: the first key wins
            unlink($tmp);
        }

        return (string) file_get_contents($file);
    }

}
