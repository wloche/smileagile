<?php
/**
 * Class OAuthKeysTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Exception\Env as EnvException;
use OAuth\Keys;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class OAuthKeysTest
 *
 * The formats of `OAUTH_PRIVATE_KEY` ({@see Keys::parsePrivateKey()}): a base64-encoded PEM (recommended), a PEM with
 * real line breaks or `\n`; and a clear error for anything else, f.e. a PEM whose `\n` became `n` (systemd)
 *
 * @package Tests\UnitTests
 */
class OAuthKeysTest extends UnitTest
{

    /** @var string|null A PEM private key, generated once */
    private static ?string $pem = null;

    /**
     * @return string
     */
    private static function pem(): string
    {
        if (self::$pem === null) {
            openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]), $pem);
            self::$pem = $pem;
        }

        return self::$pem;
    }

    /**
     * @return array [how the value is built from the PEM]
     */
    public static function validProvider(): array
    {
        return [
            'base64 on one line'             => [static fn (string $pem): string => base64_encode($pem)],
            'base64 wrapped (base64 -w 76)'  => [static fn (string $pem): string => chunk_split(base64_encode($pem), 76, "\n")],
            'PEM with real line breaks'      => [static fn (string $pem): string => $pem],
            'PEM with \n'                    => [static fn (string $pem): string => str_replace("\n", '\n', $pem)],
            'surrounded with spaces'         => [static fn (string $pem): string => "  " . base64_encode($pem) . "\n"],
        ];
    }

    /**
     * @param \Closure $value
     */
    #[Test]
    #[DataProvider('validProvider')]
    public function validKey(\Closure $value): void
    {
        $this->assertEquals(trim(self::pem()), trim(Keys::parsePrivateKey($value(self::pem()))));
    }

    /**
     * @return array [how the value is built from the PEM, the start of the expected message]
     */
    public static function invalidProvider(): array
    {
        return [
            'line breaks lost (systemd)' => [static fn (string $pem): string => str_replace("\n", 'n', $pem), 'OAUTH_PRIVATE_KEY is not a valid RSA private key'],
            'not base64'                 => [static fn (string $pem): string => 'not a key!', 'OAUTH_PRIVATE_KEY must be a base64-encoded PEM'],
            'base64 of something else'   => [static fn (string $pem): string => base64_encode('hello'), 'OAUTH_PRIVATE_KEY must be a base64-encoded PEM'],
            'a truncated key'            => [static fn (string $pem): string => base64_encode(substr($pem, 0, 300)), 'OAUTH_PRIVATE_KEY is not a valid RSA private key'],
        ];
    }

    /**
     * @param \Closure $value
     * @param string $message
     */
    #[Test]
    #[DataProvider('invalidProvider')]
    public function invalidKey(\Closure $value, string $message): void
    {
        $this->expectException(EnvException::class);
        $this->expectExceptionMessageIsOrContains($message);

        Keys::parsePrivateKey($value(self::pem()));
    }

}
