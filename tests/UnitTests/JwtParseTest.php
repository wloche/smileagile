<?php
/**
 * Class JwtParseTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Auth\Jwt;
use DateTimeImmutable;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Hmac\Sha384;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Token\InvalidTokenStructure;
use Lcobucci\JWT\Validation\RequiredConstraintsViolated;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class JwtParseTest
 *
 * `Auth\Jwt::parse()` decodes AND verifies the signature
 *
 * @package Tests\UnitTests
 */
class JwtParseTest extends UnitTest
{
    private const SECRET = 'a-secret-for-the-tests-that-is-long-enough-for-hs384-0123456789';
    private const OTHER_SECRET = 'another-secret-for-the-tests-that-is-long-enough-for-hs384-abcd';

    /** The secret before the test: false, none */
    private string|false $previousSecret = false;

    #[Before]
    public function useTheTestSecret(): void
    {
        $this->previousSecret = getenv('JWT_SECRET');
        putenv('JWT_SECRET=' . self::SECRET);
    }

    #[After]
    public function restoreTheSecret(): void
    {
        putenv($this->previousSecret === false ? 'JWT_SECRET' : 'JWT_SECRET=' . $this->previousSecret);
    }

    /**
     * @param int $userId
     * @param string $secret
     * @param Signer|null $signer
     * @return string
     */
    private function issue(int $userId, string $secret = self::SECRET, ?Signer $signer = null): string
    {
        $config = Configuration::forSymmetricSigner($signer ?? new Sha256(), InMemory::plainText($secret));

        return $config->builder()
            ->issuedBy('localhost')
            ->expiresAt(new DateTimeImmutable('+1 hour'))
            ->withClaim('user-id', $userId)
            ->getToken($config->signer(), $config->signingKey())
            ->toString();
    }

    #[Test]
    public function validTokenIsParsed(): void
    {
        $token = Jwt::parse($this->issue(42));

        $this->assertSame(42, $token->claims()->get('user-id'));
    }

    #[Test]
    public function tokenSignedWithAnotherSecretIsRejected(): void
    {
        $this->expectException(RequiredConstraintsViolated::class);

        Jwt::parse($this->issue(42, self::OTHER_SECRET));
    }

    #[Test]
    public function alteredClaimsAreRejected(): void
    {
        // The header and the signature of a token for the user 1, the claims of a token for the user 2
        [$header, , $signature] = explode('.', $this->issue(1));
        [, $claims] = explode('.', $this->issue(2));

        $this->expectException(RequiredConstraintsViolated::class);

        Jwt::parse(implode('.', [$header, $claims, $signature]));
    }

    #[Test]
    public function anotherAlgorithmIsRejected(): void
    {
        $this->expectException(RequiredConstraintsViolated::class);

        Jwt::parse($this->issue(42, self::SECRET, new Sha384()));
    }

    #[Test]
    public function unsignedTokenIsRejected(): void
    {
        [, $claims] = explode('.', $this->issue(42));
        $header = rtrim(strtr(base64_encode('{"typ":"JWT","alg":"none"}'), '+/', '-_'), '=');

        // Either not a valid structure, or not signed by us
        $this->expectException(\Lcobucci\JWT\Exception::class);

        Jwt::parse($header . '.' . $claims . '.');
    }

    #[Test]
    public function malformedTokenIsRejected(): void
    {
        $this->expectException(InvalidTokenStructure::class);

        Jwt::parse('not-a-jwt');
    }
}
