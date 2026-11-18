<?php
/**
 * Class SocialLoginTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Firebase\JWT\JWT;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Slim\Psr7\Factory\ServerRequestFactory;
use SocialLogin\ViewsController;
use SocialLogin\Exception;
use SocialLogin\OidcClient;
use SocialLogin\Providers\Dev;
use SocialLogin\Providers\Google;
use SocialLogin\Providers;
use SocialLogin\Transaction;
use Tests\Core\UnitTest;

/**
 * Class SocialLoginTest
 *
 * The social login's checks, without a provider:
 * - the ID token ({@see OidcClient::validateIdToken()}): signature with the provider's keys, algorithm, issuer,
 *   audience, expiration, nonce, subject
 * - the transaction cookie ({@see Transaction}): signed, so neither forged nor altered
 * - back_uri: a path on this site only
 *
 * @package Tests\UnitTests
 */
class SocialLoginTest extends UnitTest
{

    /** @var string The transaction's nonce */
    private const NONCE = 'the-nonce';

    /** @var string[]|null [private PEM, other private PEM], generated once */
    private static ?array $keys = null;

    /**
     * @param int $index 0: the provider's key, 1: another one
     *
     * @return string Private PEM
     */
    private static function key(int $index = 0): string
    {
        if (self::$keys === null) {
            self::$keys = [];
            for ($i = 0; $i < 2; $i++) {
                openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]), $pem);
                self::$keys[] = $pem;
            }
        }

        return self::$keys[$index];
    }

    /**
     * The provider's keys: the first key, as `kid-1`
     *
     * @return array
     */
    private static function jwks(): array
    {
        $details = openssl_pkey_get_details(openssl_pkey_get_private(self::key()));

        return ['keys' => [[
            'kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'kid' => 'kid-1',
            'n'   => JWT::urlsafeB64Encode($details['rsa']['n']),
            'e'   => JWT::urlsafeB64Encode($details['rsa']['e']),
        ]]];
    }

    /**
     * Valid claims, overridden (null removes a claim)
     *
     * @param array $override
     *
     * @return array
     */
    private static function claims(array $override = []): array
    {
        $claims = array_merge([
            'iss'            => Dev::ISSUER,
            'aud'            => Dev::CLIENT_ID,
            'sub'            => 'subject-1',
            'email'          => 'someone@example.com',
            'email_verified' => true,
            'nonce'          => self::NONCE,
            'iat'            => time(),
            'exp'            => time() + 300,
        ], $override);

        return array_filter($claims, static fn ($value) => $value !== null);
    }

    /**
     * @param array $claims
     * @param int $key
     * @param string $kid
     *
     * @return string
     */
    private static function idToken(array $claims, int $key = 0, string $kid = 'kid-1'): string
    {
        return JWT::encode($claims, self::key($key), 'RS256', $kid);
    }

    /**
     * @return OidcClient
     */
    private static function client(): OidcClient
    {
        return new OidcClient(new Dev(), null, self::jwks());
    }

    /**
     * A valid ID token: its claims
     */
    #[Test]
    public function validIdToken(): void
    {
        $claims = self::client()->validateIdToken(self::idToken(self::claims()), self::NONCE);

        $this->assertEquals('subject-1', $claims['sub']);
        $this->assertEquals('someone@example.com', $claims['email']);
        $this->assertTrue((new Dev())->isEmailVerified($claims));
        $this->assertFalse((new Dev())->isEmailVerified(self::claims(['email_verified' => false])));
        $this->assertFalse((new Dev())->isEmailVerified(self::claims(['email_verified' => null])));
    }

    /**
     * Several audiences: valid only when this client is the authorized party (`azp`)
     */
    #[Test]
    public function audiences(): void
    {
        $aud = [Dev::CLIENT_ID, 'another-client'];
        $claims = self::client()->validateIdToken(self::idToken(self::claims(['aud' => $aud, 'azp' => Dev::CLIENT_ID])), self::NONCE);
        $this->assertEquals($aud, $claims['aud']);

        $this->expectException(Exception::class);
        self::client()->validateIdToken(self::idToken(self::claims(['aud' => $aud, 'azp' => 'another-client'])), self::NONCE);
    }

    /**
     * @return array [the ID token, the expected start of the message]
     */
    public static function invalidProvider(): array
    {
        $none = static fn (array $claims): string => JWT::urlsafeB64Encode(json_encode(['typ' => 'JWT', 'alg' => 'none']))
            . '.' . JWT::urlsafeB64Encode(json_encode($claims)) . '.';

        return [
            'another client (aud)'      => [static fn () => self::idToken(self::claims(['aud' => 'another-client'])), 'ID token: audience'],
            'another issuer'            => [static fn () => self::idToken(self::claims(['iss' => 'https://evil.example'])), 'ID token: issuer'],
            'expired'                   => [static fn () => self::idToken(self::claims(['exp' => time() - 3600])), 'ID token: Expired token'],
            'no expiration'             => [static fn () => self::idToken(self::claims(['exp' => null])), 'ID token: no expiration'],
            'another nonce (replay)'    => [static fn () => self::idToken(self::claims(['nonce' => 'another'])), 'ID token: nonce'],
            'no nonce'                  => [static fn () => self::idToken(self::claims(['nonce' => null])), 'ID token: nonce'],
            'no subject'                => [static fn () => self::idToken(self::claims(['sub' => null])), 'ID token: invalid subject'],
            'signed by another key'     => [static fn () => self::idToken(self::claims(), 1), 'ID token: Signature verification failed'],
            'an unknown key'            => [static fn () => self::idToken(self::claims(), 1, 'kid-2'), 'ID token: "kid" invalid'],
            'HS256 (the key as secret)' => [static fn () => JWT::encode(self::claims(), str_repeat('s', 64), 'HS256', 'kid-1'), 'ID token: algorithm "HS256" refused'],
            'not signed (alg none)'     => [static fn () => $none(self::claims()), 'ID token: algorithm "none" refused'],
        ];
    }

    /**
     * Invalid ID tokens: refused
     *
     * @param \Closure $idToken
     * @param string $message
     */
    #[Test]
    #[DataProvider('invalidProvider')]
    public function invalidIdToken(\Closure $idToken, string $message): void
    {
        try {
            self::client()->validateIdToken($idToken(), self::NONCE);
            $this->fail('Refused expected');
        } catch (Exception $e) {
            $this->assertEquals(Exception::FAILED, $e->getReason());
            $this->assertStringStartsWith($message, $e->getMessage());
        }
    }

    /**
     * The transaction: from its cookie back, the PKCE challenge of its verifier
     */
    #[Test]
    public function transaction(): void
    {
        $transaction = Transaction::start('dev', Transaction::MODE_LINK, 42, '/views/surveys');
        $cookie = $transaction->toCookie();
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertEquals('lax', $cookie->getSameSite());

        $back = Transaction::fromRequest(self::request($cookie->getValue()));
        $this->assertEquals([$transaction->provider, $transaction->mode, 42, '/views/surveys', $transaction->state, $transaction->nonce, $transaction->verifier],
            [$back->provider, $back->mode, $back->userId, $back->backUri, $back->state, $back->nonce, $back->verifier]);
        $this->assertEquals(JWT::urlsafeB64Encode(hash('sha256', $transaction->verifier, true)), $back->getCodeChallenge());
        $this->assertNotEquals($transaction->state, Transaction::start('dev', Transaction::MODE_SIGNIN)->state, 'Random');
    }

    /**
     * A transaction cookie missing, altered (f.e. another user to link to) or forged: refused
     */
    #[Test]
    public function transactionTampered(): void
    {
        [$payload, $signature] = explode('.', Transaction::start('dev', Transaction::MODE_LINK, 42)->toCookie()->getValue());
        $data = json_decode(JWT::urlsafeB64Decode($payload), true);
        $data['user_id'] = 1;
        $altered = JWT::urlsafeB64Encode(json_encode($data)) . '.' . $signature;

        foreach (['' => 'missing', 'deleted' => 'cleared', $altered => 'altered', $payload . '.forged' => 'forged'] as $value => $case) {
            try {
                Transaction::fromRequest(self::request((string) $value));
                $this->fail("$case: refused expected");
            } catch (Exception $e) {
                $this->assertEquals(Exception::FAILED, $e->getReason(), $case);
            }
        }
    }

    /**
     * @return array [back_uri, expected]
     */
    public static function backUriProvider(): array
    {
        return [
            'a path'                 => ['/views/teams?updated_team=1#top', '/views/teams?updated_team=1#top'],
            'the OAuth authorize'    => ['/oauth/authorize?client_id=x&state=y', '/oauth/authorize?client_id=x&state=y'],
            'another site'           => ['https://evil.example/', null],
            'protocol relative'      => ['//evil.example/', null],
            'backslash'              => ['/\\evil.example/', null],
            'not a path'             => ['views/surveys', null],
            'a line break'           => ["/views\r\nLocation: https://evil.example", null],
            'none'                   => [null, null],
            'not a string'           => [['/views'], null],
            //--- The sign-in pages: My teams once signed in, not back on them
            'the account workflow'   => ['/views/users/account-workflow/0f3a-uuid', null],
            'the sign in'            => ['/views/users/auth?back_uri=/views/teams', null],
            'a provider\'s sign in' => ['/views/users/auth/google', null],
            'the sign up'            => ['/views/users/signup', null],
            'the forgotten password' => ['/views/users/forgotten-password', null],
            'the reset password'     => ['/views/users/reset-password/0f3a-uuid', null],
            'My Profile'             => ['/views/users/current', '/views/users/current'],
            //--- A page the site doesn't have: My teams rather than an error
            'an unknown page'        => ['/views/users/account-workfl', null],
            'a page alike'           => ['/views/users/authors', null],
            'a team, its id'         => ['/views/teams/12/morale', '/views/teams/12/morale'],
        ];
    }

    /**
     * back_uri: a path on this site only (no open redirect), never a sign-in page, a page the site has
     *
     * @param mixed $backUri
     * @param string|null $expected
     */
    #[Test]
    #[DataProvider('backUriProvider')]
    public function backUri(mixed $backUri, ?string $expected): void
    {
        $this->assertSame($expected, ViewsController::backUri($backUri));
    }

    /**
     * @return array [GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, the expected missing settings]
     */
    public static function googleSettingsProvider(): array
    {
        return [
            'both set'        => ['an-id', 'a-secret', []],
            'no client ID'    => ['', 'a-secret', ['GOOGLE_CLIENT_ID']],
            'no secret'       => ['an-id', '', ['GOOGLE_CLIENT_SECRET']],
            'none'            => ['', '', ['GOOGLE_CLIENT_ID', 'GOOGLE_CLIENT_SECRET']],
            'blank, not set'  => ['  ', "\n", ['GOOGLE_CLIENT_ID', 'GOOGLE_CLIENT_SECRET']],
        ];
    }

    /**
     * Google is offered only with its client ID and secret: else not configured, and what's missing is known (for the
     * error logged on a sign in attempt)
     *
     * @param string $clientId
     * @param string $clientSecret
     * @param string[] $missing
     */
    #[Test]
    #[DataProvider('googleSettingsProvider')]
    public function googleSettings(string $clientId, string $clientSecret, array $missing): void
    {
        $saved = [getenv(Google::ENV_CLIENT_ID), getenv(Google::ENV_CLIENT_SECRET)];
        putenv(Google::ENV_CLIENT_ID . '=' . $clientId);
        putenv(Google::ENV_CLIENT_SECRET . '=' . $clientSecret);
        try {
            $google = new Google();
            $this->assertEquals($missing, $google->getMissingSettings());
            $this->assertSame($missing === [], $google->isConfigured());
            $this->assertSame($missing === [], isset(Providers::configured()['google']), 'Offered');
        } finally {
            putenv(Google::ENV_CLIENT_ID . ($saved[0] === false ? '' : '=' . $saved[0]));
            putenv(Google::ENV_CLIENT_SECRET . ($saved[1] === false ? '' : '=' . $saved[1]));
        }
    }

    /**
     * @param string $cookie
     *
     * @return \Psr\Http\Message\ServerRequestInterface
     */
    private static function request(string $cookie): \Psr\Http\Message\ServerRequestInterface
    {
        return (new ServerRequestFactory())->createServerRequest('GET', 'http://localhost/views/users/auth/dev/callback')
            ->withCookieParams($cookie === '' ? [] : [Transaction::COOKIE => $cookie]);
    }

}
