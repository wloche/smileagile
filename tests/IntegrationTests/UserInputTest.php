<?php
/**
 * Class UserInputTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use Fig\Http\Message\StatusCodeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class UserInputTest
 *
 * The users' input: a sign up takes its own fields only (never its state, plan, UUID), a password is a text, not empty;
 * a profile's names are mandatory texts
 *
 * The test client sets its user at its first request: one user per test (a guest: none)
 *
 * @package Tests\IntegrationTests
 */
class UserInputTest extends IntegrationTest
{

    /** User Id to be used for the tests: none (a guest) by default, an administrator for the clean up */
    protected ?int $userId = null;

    /** @var string The account signed up */
    private const EMAIL = 'unittest-input@smileagile.io';

    /** @var string Its password */
    private const PASSWORD = 's3cr3t-input-pwd';

    /**
     * A sign up with its state, plan and UUID: ignored, the account inactive, its email to validate
     *
     * @return array The account as saved
     */
    #[Test]
    public function signUpOnlyItsFields(): array
    {
        $response = $this->getHttp()->post('/api/users', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'email' => self::EMAIL, 'firstname' => 'Unit', 'lastname' => 'INPUT', 'password' => self::PASSWORD,
                'is_active' => 1, 'is_email_validated' => 1, 'plan' => 'enterprise', 'plan_expires' => '2099-12-31',
                'uuid' => str_repeat('a', 36),
            ],
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());

        $user = self::saved();
        $this->assertNotNull($user, 'The account saved');
        $this->assertSame(0, (int) $user['is_active'], 'Active: an administrator activates it');
        $this->assertSame(0, (int) $user['is_email_validated'], 'Validated: its owner validates it');
        $this->assertSame('beta', $user['plan']);
        $this->assertNull($user['plan_expires']);
        $this->assertNotEquals(str_repeat('a', 36), $user['uuid']);

        return $user;
    }

    /**
     * Sign ups without a password, or not a text
     *
     * @return array
     */
    public static function invalidPasswordsProvider(): array
    {
        return [
            'no password'     => [[]],
            'an empty one'    => [['password' => '']],
            'a list'          => [['password' => [self::PASSWORD]]],
        ];
    }

    /**
     * A sign up without a valid password: refused (400), no account
     *
     * @param array $password
     */
    #[Test]
    #[DataProvider('invalidPasswordsProvider')]
    public function signUpWithoutPassword(array $password): void
    {
        $email = 'unittest-input-nopwd@smileagile.io';
        $response = $this->getHttp()->post('/api/users', [
            'headers' => ['Content-Type' => 'application/json'],
            'http_errors' => false,
            'json' => ['email' => $email, 'firstname' => 'Unit', 'lastname' => 'INPUT'] + $password,
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_BAD_REQUEST, $response->getStatusCode());
        $this->assertNull(self::saved($email), 'An account saved anyway');
    }

    /**
     * A sign up whose JSON body is not an object (a text): refused (400, \Core\Request::getParsedObject())
     */
    #[Test]
    public function signUpNotAnObject(): void
    {
        $response = $this->getHttp()->post('/api/users', [
            'headers' => ['Content-Type' => 'application/json'],
            'http_errors' => false,
            'body' => '"' . self::EMAIL . '"',
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_BAD_REQUEST, $response->getStatusCode());
    }

    /**
     * Sign ups with an email not one
     *
     * @return array
     */
    public static function invalidEmailsProvider(): array
    {
        return [
            'no email'     => [null],
            'a list'       => [['unittest-input-list@example.com']],
            'no domain'    => ['unittest-input-nodomain@'],
            'no dot'       => ['unittest-input-nodot@example'],
            'a space'      => ['unittest-input space@example.com'],
        ];
    }

    /**
     * A sign up without a valid email: refused (400), no account
     *
     * @param mixed $email
     */
    #[Test]
    #[DataProvider('invalidEmailsProvider')]
    public function signUpWithoutValidEmail(mixed $email): void
    {
        $response = $this->getHttp()->post('/api/users', [
            'headers' => ['Content-Type' => 'application/json'],
            'http_errors' => false,
            'json' => ['email' => $email, 'password' => self::PASSWORD, 'firstname' => 'Unit', 'lastname' => 'INPUT'],
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_BAD_REQUEST, $response->getStatusCode());
        $this->assertStringContainsString('email', (string) $response->getBody());
        if (is_string($email)) {
            $this->assertNull(self::saved($email), 'An account saved anyway');
        }
    }

    /**
     * Sign ups with an email the forms used to refuse: a long domain ending, an apostrophe
     *
     * @return array
     */
    public static function unusualEmailsProvider(): array
    {
        return [
            'a long ending' => ['unittest-input@example.consulting'],
            'an apostrophe' => ["unittest-input.o'brien@example.info"],
        ];
    }

    /**
     * A sign up with such an email: created (201); deleted after
     *
     * @param string $email
     */
    #[Test]
    #[DataProvider('unusualEmailsProvider')]
    public function signUpUnusualEmail(string $email): void
    {
        $response = $this->getHttp()->post('/api/users', [
            'headers' => ['Content-Type' => 'application/json'],
            'http_errors' => false,
            'json' => ['email' => $email, 'password' => self::PASSWORD, 'firstname' => 'Unit', 'lastname' => 'INPUT'],
        ]);
        $saved = self::saved($email);
        if ($saved !== null) {
            (new \Users\Deletion(Env::getDb()))->delete((new \Users\Mapper(Env::getDb()))->getById((int) $saved['user_id']));
        }
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode(), (string) $response->getBody());
        $this->assertNotNull($saved, 'Saved');
    }

    /**
     * A sign in with a password not a text: as wrong credentials (404)
     *
     * @param array $user
     */
    #[Test]
    #[Depends('signUpOnlyItsFields')]
    public function signInWithPasswordNotAText(array $user): void
    {
        $response = $this->getHttp()->post('/api/users/auth', [
            'headers' => ['Content-Type' => 'application/json'],
            'http_errors' => false,
            'json' => ['email' => self::EMAIL, 'password' => [self::PASSWORD]],
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_NOT_FOUND, $response->getStatusCode());
    }

    /**
     * A password reset without a password: refused (400), the password unchanged
     *
     * @param array $user
     */
    #[Test]
    #[Depends('signUpOnlyItsFields')]
    public function resetPasswordWithoutPassword(array $user): void
    {
        $response = $this->getHttp()->post("/api/users/reset-password/{$user['uuid']}", [
            'headers' => ['Content-Type' => 'application/json'],
            'http_errors' => false,
            'json' => ['email' => self::EMAIL],
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_BAD_REQUEST, $response->getStatusCode());
        $this->assertSame($user['hash'], self::saved()['hash'] ?? null, 'The password changed');
    }

    /**
     * A password reset: 204, no body; the password changed, the link's uuid too (used once)
     *
     * @param array $user
     */
    #[Test]
    #[Depends('signUpOnlyItsFields')]
    #[Depends('resetPasswordWithoutPassword')]
    public function resetPassword(array $user): void
    {
        $password = self::PASSWORD . '-reset';
        $response = $this->getHttp()->post("/api/users/reset-password/{$user['uuid']}", [
            'headers' => ['Content-Type' => 'application/json'],
            'http_errors' => false,
            'json' => ['email' => self::EMAIL, 'password' => $password, 'password_confirm' => $password],
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame('', (string) $response->getBody());

        $saved = self::saved();
        $this->assertNotSame($user['hash'], $saved['hash'] ?? null, 'The password changed');
        $this->assertNotSame($user['uuid'], $saved['uuid'] ?? null, 'The link used once');
    }

    /**
     * A profile update without its names: refused (416), the profile unchanged
     */
    #[Test]
    public function updateProfileWithoutName(): void
    {
        $this->userId = 1;
        $before = self::saved(null, 1);

        $response = $this->getHttp()->put('/api/users/current', [
            'headers' => ['Content-Type' => 'application/json'],
            'http_errors' => false,
            'json' => ['middlename' => 'X', 'language' => 'en_US'],
        ]);
        $this->assertEquals(416, $response->getStatusCode());
        $this->assertSame($before, self::saved(null, 1), 'The profile changed');
    }

    /**
     * The account deleted, by an administrator
     *
     * @param array $user
     */
    #[Test]
    #[Depends('signUpOnlyItsFields')]
    public function deleteTheAccount(array $user): void
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot delete users by Env settings');
        }
        $this->userId = 1;
        $response = $this->getHttp()->delete("/api/users/{$user['user_id']}");
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
        $this->assertNull(self::saved());
    }

    /**
     * An account as saved, by its email or ID
     *
     * @param string|null $email {@see EMAIL} by default
     * @param int|null $userId
     * @return array|null
     */
    private static function saved(?string $email = null, ?int $userId = null): ?array
    {
        $stmt = $userId !== null
            ? Env::getDb()->prepare('SELECT * FROM user WHERE user_id = ?')
            : Env::getDb()->prepare('SELECT * FROM user WHERE email = ?');
        $stmt->execute([$userId ?? $email ?? self::EMAIL]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

}
