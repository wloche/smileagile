<?php
/**
 * Class PasswordPolicyEndpointsTest
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use Tests\Core\IntegrationTest;
use Users\Entity;
use Users\PasswordPolicy;

/**
 * The password policy (Users\PasswordPolicy) where a password is set: the sign-up, the reset, an administrator's, the
 * server's check; a refusal (400) naming its rule, the password unchanged. An existing password, out of the policy, still
 * signs in
 *
 * @package Tests\IntegrationTests
 */
final class PasswordPolicyEndpointsTest extends IntegrationTest
{
    /** An administrator, for an administrator's change */
    protected ?int $userId = 1;

    private const string EMAIL = 'password-policy-test@example.com';

    private const string PASSWORD = 'a quiet river under the old bridge';

    /**
     * The test account and its attempts deleted
     */
    #[After]
    public function deleteAccount(): void
    {
        (new \Users\SignInAttempts(Env::getDb()))->forget(self::EMAIL);
        Env::getDb()->exec("DELETE FROM user WHERE email = '" . self::EMAIL . "'");
    }

    /**
     * @return array<string, array{string, string}> [password, the rule it breaks]
     */
    public static function refused(): array
    {
        return [
            'too short' => ['short pwd', PasswordPolicy::RULE_TOO_SHORT],
            'too long'  => [str_repeat('a quiet river ', 10), PasswordPolicy::RULE_TOO_LONG],
            'common'    => ['qwertyuiop123', PasswordPolicy::RULE_COMMON],
            'the email' => [self::EMAIL . ' 2026', PasswordPolicy::RULE_PERSONAL],
            'guessable' => ['asecretpassword', PasswordPolicy::RULE_GUESSABLE],
            // Accepted by zxcvbn's English dictionaries alone: the French ones in use
            'guessable, in French' => ['joyeux anniversaire', PasswordPolicy::RULE_GUESSABLE],
        ];
    }

    /**
     * The sign-up: refused, no account; a passphrase with spaces and accents accepted
     */
    #[Test]
    #[DataProvider('refused')]
    public function theSignUp(string $password, string $rule): void
    {
        $response = self::guest()->post('/api/users', ['json' => ['email' => self::EMAIL, 'password' => $password, 'firstname' => 'Pass', 'lastname' => 'Word']]);
        $this->assertRefused($response, $rule);
        $this->assertNull(self::hash(), 'No account');

        $response = self::guest()->post('/api/users', ['json' => ['email' => self::EMAIL, 'password' => 'élan vital à la plage', 'firstname' => 'Pass', 'lastname' => 'Word']]);
        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());
    }

    /**
     * The reset (the forgotten password's link): refused, the password unchanged; then accepted, a French passphrase
     */
    #[Test]
    #[DataProvider('refused')]
    public function theReset(string $password, string $rule): void
    {
        $user = self::account();
        $before = self::hash();

        $response = self::guest()->post('/api/users/reset-password/' . $user->getUuid(), ['json' => ['email' => self::EMAIL, 'password' => $password, 'password_confirm' => $password]]);
        $this->assertRefused($response, $rule);
        $this->assertSame($before, self::hash(), 'The password unchanged');

        $response = self::guest()->post('/api/users/reset-password/' . $user->getUuid(), ['json' => ['email' => self::EMAIL, 'password' => 'un vieux pont sur la rivière', 'password_confirm' => 'un vieux pont sur la rivière']]);
        $this->assertSame(204, $response->getStatusCode(), (string) $response->getBody());
    }

    /**
     * An administrator setting a user's password: refused, unchanged; then accepted
     */
    #[Test]
    public function anAdministratorsChange(): void
    {
        $user = self::account();
        $before = self::hash();

        $response = $this->getHttp()->patch('/api/users/' . $user->getId() . '/password', ['json' => [['op' => 'replace', 'path' => '/', 'value' => 'qwertyuiop123']], 'http_errors' => false]);
        $this->assertRefused($response, PasswordPolicy::RULE_COMMON);
        $this->assertSame($before, self::hash(), 'The password unchanged');

        $response = $this->getHttp()->patch('/api/users/' . $user->getId() . '/password', ['json' => [['op' => 'replace', 'path' => '/', 'value' => self::PASSWORD . ' again']], 'http_errors' => false]);
        $this->assertSame(204, $response->getStatusCode(), (string) $response->getBody());
        $this->assertNotSame($before, self::hash(), 'The password changed');
    }

    /**
     * The server's check: the rules, the email if given
     */
    #[Test]
    public function theServersCheck(): void
    {
        $this->assertRefused(self::guest()->post('/backdoor/password', ['json' => ['password' => 'short pwd']]), PasswordPolicy::RULE_TOO_SHORT);
        $this->assertRefused(self::guest()->post('/backdoor/password', ['json' => ['password' => self::EMAIL . ' 2026', 'email' => self::EMAIL]]), PasswordPolicy::RULE_PERSONAL);
        $this->assertSame(200, self::guest()->post('/backdoor/password', ['json' => ['password' => self::PASSWORD]])->getStatusCode());
    }

    /**
     * An existing password out of the policy (set before it): the sign-in as before
     */
    #[Test]
    public function anExistingPasswordSignsIn(): void
    {
        self::account('old-pwd');

        $response = self::guest()->post('/api/users/auth', ['json' => ['email' => self::EMAIL, 'password' => 'old-pwd']]);
        $this->assertSame(204, $response->getStatusCode(), (string) $response->getBody());
        $this->assertNotSame('', $response->getHeaderLine('Set-Cookie'), 'Signed in');
    }

    /**
     * A refusal: 400, its rule named
     *
     * @param ResponseInterface $response
     * @param string            $rule
     */
    private function assertRefused(ResponseInterface $response, string $rule): void
    {
        $this->assertSame(400, $response->getStatusCode(), (string) $response->getBody());
        $error = json_decode((string) $response->getBody(), true)['error'] ?? null;
        $this->assertSame(PasswordPolicy::message($rule), $error);
    }

    /**
     * The test account, active, its email confirmed (its password set without the policy, as an older one)
     *
     * @param string $password
     *
     * @return Entity
     */
    private static function account(string $password = self::PASSWORD): Entity
    {
        $mapper = new \Users\Mapper(Env::getDb());
        $user = $mapper->save(new Entity(['email' => self::EMAIL, 'firstname' => 'Pass', 'lastname' => 'Word', 'middlename' => '']));
        $user->computeHash($password);
        $user = $mapper->updatePassword($user);
        Env::getDb()->exec('UPDATE user SET is_active = 1, is_email_validated = 1 WHERE user_id = ' . $user->getId());

        return $user;
    }

    /**
     * @return string|null The test account's password hash, null without an account
     */
    private static function hash(): ?string
    {
        $hash = Env::getDb()->query("SELECT hash FROM user WHERE email = '" . self::EMAIL . "'")->fetchColumn();

        return $hash === false ? null : (string) $hash;
    }

    /**
     * A guest's client, the errors as responses
     *
     * @return Client
     */
    private static function guest(): Client
    {
        return new Client(['base_uri' => 'http://localhost/', 'allow_redirects' => false, 'http_errors' => false]);
    }
}
