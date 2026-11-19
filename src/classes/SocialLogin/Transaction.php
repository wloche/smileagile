<?php
/**
 * Class Transaction
 *
 * @package SocialLogin
 */
declare(strict_types=1);

namespace SocialLogin;

use Core\Env;
use Firebase\JWT\JWT;
use HansOtt\PSR7Cookies\SetCookie;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class Transaction
 *
 * One social login, from the redirect to the provider until its callback: kept in a short-lived cookie, signed (HMAC
 * with the JWT secret) so that it can't be forged.
 * - `state`: the callback answers this browser's request (CSRF)
 * - `nonce`: the ID token was issued for this request (replay)
 * - the PKCE verifier: only this server can exchange the code
 * - the mode: sign in (or up), or link to the logged in user (My Profile)
 *
 * SameSite=lax: the callback is a navigation from the provider's site, which a lax cookie follows.
 *
 * @package SocialLogin
 */
final class Transaction
{

    /** The cookie */
    public const string COOKIE = 'social_login';
    /** Seconds to complete the flow at the provider */
    public const int TTL = 600;
    /** Sign in, or sign up */
    public const string MODE_SIGNIN = 'signin';
    /** Link to the logged in user */
    public const string MODE_LINK = 'link';

    /**
     * @param string $provider
     * @param string $mode
     * @param int|null $userId The user to link to (MODE_LINK)
     * @param string|null $backUri Where to go once signed in: a path on this site
     * @param string $state
     * @param string $nonce
     * @param string $verifier PKCE
     * @param int $expiresAt
     */
    private function __construct(
        public readonly string $provider,
        public readonly string $mode,
        public readonly ?int $userId,
        public readonly ?string $backUri,
        #[\SensitiveParameter] public readonly string $state,
        #[\SensitiveParameter] public readonly string $nonce,
        #[\SensitiveParameter] public readonly string $verifier,
        public readonly int $expiresAt
    ) {
    }

    /**
     * A new transaction, with random state, nonce and PKCE verifier
     *
     * @param string $provider
     * @param string $mode
     * @param int|null $userId
     * @param string|null $backUri
     *
     * @return self
     *
     * @throws \Random\RandomException
     */
    public static function start(string $provider, string $mode, ?int $userId = null, ?string $backUri = null): self
    {
        return new self(
            $provider,
            $mode,
            $userId,
            $backUri,
            self::random(),
            self::random(),
            self::random(),
            time() + self::TTL
        );
    }

    /**
     * The PKCE challenge (S256) of the verifier
     *
     * @return string
     */
    public function getCodeChallenge(): string
    {
        return JWT::urlsafeB64Encode(hash('sha256', $this->verifier, true));
    }

    /**
     * The transaction of the request's cookie: signed, not expired
     *
     * @param Request $request
     *
     * @return self
     *
     * @throws Exception FAILED: no cookie, a forged or an expired one
     */
    public static function fromRequest(Request $request): self
    {
        $value = (string) ($request->getCookieParams()[self::COOKIE] ?? '');
        $parts = explode('.', $value);
        if (count($parts) !== 2 || !hash_equals(self::sign($parts[0]), $parts[1])) {
            throw new Exception(Exception::FAILED, 'No transaction cookie, or a forged one');
        }

        $data = json_decode(JWT::urlsafeB64Decode($parts[0]), true);
        if (!is_array($data) || ($data['exp'] ?? 0) < time()) {
            throw new Exception(Exception::FAILED, 'Transaction expired');
        }

        return new self(
            (string) $data['provider'],
            (string) $data['mode'],
            isset($data['user_id']) ? (int) $data['user_id'] : null,
            isset($data['back_uri']) ? (string) $data['back_uri'] : null,
            (string) $data['state'],
            (string) $data['nonce'],
            (string) $data['verifier'],
            (int) $data['exp']
        );
    }

    /**
     * The cookie keeping the transaction
     *
     * @return SetCookie
     *
     * @throws \Core\Exception\Env
     */
    public function toCookie(): SetCookie
    {
        $payload = JWT::urlsafeB64Encode(json_encode([
            'provider' => $this->provider,
            'mode'     => $this->mode,
            'user_id'  => $this->userId,
            'back_uri' => $this->backUri,
            'state'    => $this->state,
            'nonce'    => $this->nonce,
            'verifier' => $this->verifier,
            'exp'      => $this->expiresAt,
        ]));

        return self::cookie($payload . '.' . self::sign($payload), $this->expiresAt);
    }

    /**
     * The cookie deleting the transaction: a transaction is used once
     *
     * @return SetCookie
     */
    public static function clearCookie(): SetCookie
    {
        return self::cookie('deleted', 1);
    }

    /**
     * @param string $value
     * @param int $expiresAt
     *
     * @return SetCookie
     */
    private static function cookie(string $value, int $expiresAt): SetCookie
    {
        return new SetCookie(self::COOKIE, $value, $expiresAt, '/views/users/auth/', '', Env::isProd(), true, 'lax');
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
        return JWT::urlsafeB64Encode(hash_hmac('sha256', 'social-login|' . $payload, Env::getJwtSecret(), true));
    }

    /**
     * @return string 256 random bits, base64url
     *
     * @throws \Random\RandomException
     */
    private static function random(): string
    {
        return JWT::urlsafeB64Encode(random_bytes(32));
    }

}
