<?php
/**
 * Class SignInAttemptsTest
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use Tests\Core\IntegrationTest;
use Users\Entity;
use Users\SignInAttempts;

/**
 * The failed sign-ins limited (Users\SignInAttempts): per account and IP, per account, per IP, over a window; 429 and
 * Retry-After past a limit, the password not checked; an unknown email as a known one; a success clearing its
 * account's failures from its IP; the forgotten password's emails, one every few minutes
 *
 * The addresses: the documentation's (TEST-NET-3, 203.0.113.0/24), through X-Forwarded-For
 *
 * @package Tests\IntegrationTests
 */
final class SignInAttemptsTest extends IntegrationTest
{
    private const string EMAIL = 'sign-in-attempts-test@example.com';

    private const string PASSWORD = 'r1ght-pwd-for-the-limits';

    /** The account, active, its email confirmed */
    private Entity $user;

    /**
     * A new account, no attempt left from a previous test
     */
    #[Before]
    public function createAccount(): void
    {
        $this->deleteAccount();
        $mapper = new \Users\Mapper(Env::getDb());
        $user = $mapper->save(new Entity(['email' => self::EMAIL, 'firstname' => 'Sign', 'lastname' => 'In', 'middlename' => '']));
        $user->computeHash(self::PASSWORD);
        $this->user = $mapper->updatePassword($user);
        Env::getDb()->exec('UPDATE user SET is_active = 1, is_email_validated = 1 WHERE user_id = ' . $this->user->getId());
    }

    /**
     * The account, its attempts and the test addresses' ones deleted
     */
    #[After]
    public function deleteAccount(): void
    {
        (new SignInAttempts(Env::getDb()))->forget(self::EMAIL);
        Env::getDb()->exec("DELETE FROM auth_attempt WHERE ip LIKE '203.0.113.%'");
        Env::getDb()->exec("DELETE FROM user WHERE email = '" . self::EMAIL . "'");
    }

    /**
     * An account from one IP: refused past the limit, the right password too; from another IP, allowed
     */
    #[Test]
    public function anAccountFromOneIp(): void
    {
        for ($i = 0; $i < SignInAttempts::PER_ACCOUNT_AND_IP; $i++) {
            $this->assertSame(404, self::signIn(self::EMAIL, 'wrong', '203.0.113.1')->getStatusCode(), "Failure $i");
        }

        $refused = self::signIn(self::EMAIL, self::PASSWORD, '203.0.113.1');
        $this->assertSame(429, $refused->getStatusCode(), 'The right password, not checked');
        $wait = (int) $refused->getHeaderLine('Retry-After');
        $this->assertGreaterThan(SignInAttempts::WINDOW - 60, $wait);
        $this->assertLessThanOrEqual(SignInAttempts::WINDOW, $wait);

        $this->assertSame(204, self::signIn(self::EMAIL, self::PASSWORD, '203.0.113.2')->getStatusCode(), 'Its owner, from another address');
    }

    /**
     * Allowed again once the failures are out of the window
     */
    #[Test]
    public function allowedAgainAfterTheWait(): void
    {
        for ($i = 0; $i < SignInAttempts::PER_ACCOUNT_AND_IP; $i++) {
            self::signIn(self::EMAIL, 'wrong', '203.0.113.3');
        }
        $this->assertSame(429, self::signIn(self::EMAIL, self::PASSWORD, '203.0.113.3')->getStatusCode());

        Env::getDb()->exec("UPDATE auth_attempt SET created_on = NOW() - INTERVAL " . (SignInAttempts::WINDOW + 1) . " SECOND WHERE ip = '203.0.113.3'");
        $this->assertSame(204, self::signIn(self::EMAIL, self::PASSWORD, '203.0.113.3')->getStatusCode());
    }

    /**
     * An unknown email: limited as a known one, the same answers (it can't tell an account exists)
     */
    #[Test]
    public function anUnknownEmailAsAKnownOne(): void
    {
        $unknown = 'nobody-' . bin2hex(random_bytes(4)) . '@example.com';
        $answers = [];
        foreach ([self::EMAIL, $unknown] as $email) {
            for ($i = 0; $i <= SignInAttempts::PER_ACCOUNT_AND_IP; $i++) {
                $answers[$email][] = self::signIn($email, 'wrong', '203.0.113.4')->getStatusCode();
            }
        }

        $this->assertSame(array_merge(array_fill(0, SignInAttempts::PER_ACCOUNT_AND_IP, 404), [429]), $answers[self::EMAIL]);
        $this->assertSame($answers[self::EMAIL], $answers[$unknown]);
        (new SignInAttempts(Env::getDb()))->forget($unknown);
    }

    /**
     * A success clears its account's failures from its IP: the limit counted again from there
     */
    #[Test]
    public function aSuccessClearsTheFailures(): void
    {
        for ($i = 1; $i < SignInAttempts::PER_ACCOUNT_AND_IP; $i++) {
            self::signIn(self::EMAIL, 'wrong', '203.0.113.5');
        }
        $this->assertSame(204, self::signIn(self::EMAIL, self::PASSWORD, '203.0.113.5')->getStatusCode());

        for ($i = 1; $i < SignInAttempts::PER_ACCOUNT_AND_IP; $i++) {
            $this->assertSame(404, self::signIn(self::EMAIL, 'wrong', '203.0.113.5')->getStatusCode(), "Failure $i, after the success");
        }
    }

    /**
     * An account from many IPs: refused from any IP past the account-wide limit
     */
    #[Test]
    public function anAccountFromManyIps(): void
    {
        for ($i = 0; $i < SignInAttempts::PER_ACCOUNT; $i++) {
            $this->assertSame(404, self::signIn(self::EMAIL, 'wrong', '203.0.113.' . (10 + $i))->getStatusCode(), "Failure $i");
        }

        $this->assertSame(429, self::signIn(self::EMAIL, self::PASSWORD, '203.0.113.99')->getStatusCode(), 'A new address');
    }

    /**
     * One IP, many accounts: refused for any account past the IP's limit
     */
    #[Test]
    public function oneIpManyAccounts(): void
    {
        for ($i = 0; $i < SignInAttempts::PER_IP; $i++) {
            $this->assertSame(404, self::signIn("nobody-$i-limits@example.com", 'wrong', '203.0.113.6')->getStatusCode(), "Failure $i");
        }

        $this->assertSame(429, self::signIn(self::EMAIL, self::PASSWORD, '203.0.113.6')->getStatusCode(), 'Another account');
        $this->assertSame(204, self::signIn(self::EMAIL, self::PASSWORD, '203.0.113.7')->getStatusCode(), 'Another address');
        for ($i = 0; $i < SignInAttempts::PER_IP; $i++) {
            (new SignInAttempts(Env::getDb()))->forget("nobody-$i-limits@example.com");
        }
    }

    /**
     * The forgotten password: one email every few minutes per account, the same answer (204) either way
     */
    #[Test]
    public function theForgottenPasswordsEmails(): void
    {
        $mapper = new \Users\Mapper(Env::getDb());
        $client = self::client('203.0.113.8');

        $this->assertSame(204, $client->post('/api/users/forgotten-password', ['json' => ['email' => self::EMAIL]])->getStatusCode());
        $sent = $mapper->getById($this->user->getId())->getUuid();
        $this->assertNotSame($this->user->getUuid(), $sent, 'Sent: a new reset link');

        $this->assertSame(204, $client->post('/api/users/forgotten-password', ['json' => ['email' => self::EMAIL]])->getStatusCode());
        $this->assertSame($sent, $mapper->getById($this->user->getId())->getUuid(), 'Too soon: none sent, the link sent kept');

        Env::getDb()->exec("UPDATE auth_attempt SET created_on = NOW() - INTERVAL " . (SignInAttempts::RESET_DELAY + 1) . " SECOND WHERE kind = 'reset' AND ip = '203.0.113.8'");
        $client->post('/api/users/forgotten-password', ['json' => ['email' => self::EMAIL]]);
        $this->assertNotSame($sent, $mapper->getById($this->user->getId())->getUuid(), 'After the delay: sent again');
    }

    /**
     * The email confirmation's form (email and password) limited too
     */
    #[Test]
    public function theEmailConfirmationToo(): void
    {
        for ($i = 0; $i < SignInAttempts::PER_ACCOUNT_AND_IP; $i++) {
            self::signIn(self::EMAIL, 'wrong', '203.0.113.9');
        }

        $response = self::client('203.0.113.9')->post('/api/users/email-validation', ['json' => ['email' => self::EMAIL, 'password' => self::PASSWORD, 'token' => 'any']]);
        $this->assertSame(429, $response->getStatusCode());
        $this->assertNotSame('', $response->getHeaderLine('Retry-After'));
    }

    /**
     * The sign-in page's wait texts: one per minute of the window, the singular or the plural by the language's rule
     * (its .po)
     */
    #[Test]
    public function theWaitsTexts(): void
    {
        $minutes = intdiv(SignInAttempts::WINDOW, 60);
        $english = self::waits('/views/users/auth?lang=en');
        $this->assertCount($minutes, $english, 'A text per minute');
        $this->assertSame('Too many failed attempts: try again in 1 minute.', $english[1]);
        $this->assertSame('Too many failed attempts: try again in 2 minutes.', $english[2]);
        $this->assertSame('Too many failed attempts: try again in ' . $minutes . ' minutes.', $english[$minutes]);

        $french = self::waits('/views/users/auth?lang=fr');
        $this->assertSame('Trop de tentatives échouées : réessaie dans 1 minute.', $french[1], 'French: the singular for 1, its number kept');
        $this->assertSame('Trop de tentatives échouées : réessaie dans 2 minutes.', $french[2]);
    }

    /**
     * A page's wait texts, by their minutes
     *
     * @param string $uri
     *
     * @return array<int, string>
     */
    private static function waits(string $uri): array
    {
        $page = (string) self::client('203.0.113.1')->get($uri)->getBody();
        preg_match_all('#<span class="wait is-hidden" data-minutes="(\d+)">([^<]*)</span>#', $page, $matches);

        return array_combine(array_map('intval', $matches[1]), array_map(fn(string $text): string => html_entity_decode($text, ENT_QUOTES), $matches[2]));
    }

    /**
     * @param string $email
     * @param string $password
     * @param string $ip
     *
     * @return ResponseInterface
     */
    private static function signIn(string $email, string $password, string $ip): ResponseInterface
    {
        return self::client($ip)->post('/api/users/auth', ['json' => ['email' => $email, 'password' => $password]]);
    }

    /**
     * A guest's client from an address (X-Forwarded-For, as CloudFront's), the errors as responses
     *
     * @param string $ip
     *
     * @return Client
     */
    private static function client(string $ip): Client
    {
        return new Client([
            'base_uri' => 'http://localhost/',
            'allow_redirects' => false,
            'http_errors' => false,
            'headers' => ['X-Forwarded-For' => $ip],
        ]);
    }
}
