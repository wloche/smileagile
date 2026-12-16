<?php
/**
 * Class UserTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use Core\Exception\NotFound;
use Core\Exception\Range;
use Core\Exception\Runtime;
use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\ClientException;
use Tests\Core\IntegrationTest;
use Users\Entity;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class UserTest
 *
 * @package Tests\IntegrationTests
 */
class UserTest extends IntegrationTest
{
    /** Generic Check Pages Are Accessible test */
    use CheckPagesAreAccessibleTrait;
    /** The administrators told about a new account */
    use NewAccountLogTrait;

    /** User Id to be used for the tests */
    protected ?int $userId = 1;

    /** @var array<array{0: string, 1: bool, 2?: bool}> Accessible Pages: read by CheckPagesAreAccessibleTrait (reflection) */
    protected const ACCESSIBLE_PAGES_PROVIDER = [
        ['/views/users', true],        // Protected page
        ['/views/users', false, true], // Should pass with current user_id
    ];

    /** @var string Email */
    private const EMAIL = 'unittest@smileagile.io';
    /** @var string Password */
    private const PASSWORD = 's3cr3t-pwd-for-the-tests';
    /** @var string Language */
    private const LANGUAGE = 'fr-FR';

    /** @var array|string[] Test user */
    private static array $user = [
        'email'    => self::EMAIL,
        'firstname' => 'Unit',
        'middlename' => 'MiddleName',
        'lastname' => 'TEST',
        'password' => self::PASSWORD,
        'password_confirm' => self::PASSWORD,
        'plan' => 'beta',
        'language' => self::LANGUAGE
    ];

    /**
     * patch theme provider
     *
     * @return array
     */
    public static function patchThemeProvider(): array
    {
        return [
            ['replace', '/theme', 'dark', StatusCodeInterface::STATUS_NO_CONTENT],          // valid theme
            ['replace', '/theme', 'light', StatusCodeInterface::STATUS_NO_CONTENT],         // valid theme
            ['replace', '/theme', '', StatusCodeInterface::STATUS_NO_CONTENT],              // removing user's choice
            ['replace', 'theme', '', 501],               // invalid path
            ['replace', '/theme', 'invalid-theme', 400], // invalid theme
            ['add',     '/theme', 'light', 501],         // invalid operation
            ['replace', '/active', 'light', 501],        // not supported path
        ];
    }

    /**
     * Create a User
     *
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    public function createUser(): Entity
    {
        $size = self::logSize();
        $user = $this->postUser(new Entity(self::$user));

        //--- Not at the bare sign-up (an unconfirmed email: a typo, a bot): once the email validated
        $this->assertEquals([], self::newAccountNotices($size, $user->getUserId()), 'The administrators not told yet');

        //--- The confirmation email's link: a token of its own
        $confirmation = new \Users\EmailConfirmation(Env::getDb());
        $this->assertFalse($confirmation->isLegacy($user), 'A link sent');
        $this->assertGreaterThan(0, $confirmation->secondsBeforeResend($user->getId()), 'Just sent');

        return $user;
    }

    /**
     * Test POST /teams (again, expected to work just fine!!)
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('createUser')]
    public function createUserAgain(Entity $user): void
    {
        try {
            $this->postUser(new Entity(self::$user));
            $this->fail('Expected a conflict exception');
        } catch (ClientException $e) {
            $this->assertEquals(409, $e->getCode());
        }
    }

    /**
     * Try to authenticate the user via POST /api/users/auth: should fail
     *
     * @covers \Users\ApiController::auth()
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('createUser')]
    public function unsuccessfulAuthDueToEmail(Entity $user): void
    {
        $this->unsetUserId();

        $client = $this->getHttp();
        try {
            $response = $client->post('/api/users/auth',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' =>
                        [
                            "email"    => self::EMAIL,
                            "password" => self::PASSWORD
                        ]
                ]
            );
            $this->fail("Expected a 404 error ");
        } catch (BadResponseException $e) {
            $this->assertEquals(416, $e->getCode());
            $location = json_decode((string) $e->getResponse()->getBody(), true)['location'] ?? null;
            $this->assertSame('/views/users/account-workflow/' . $user->getUuid(), $location, 'The account workflow: the email to validate');
        }
        $this->resetUserId();
    }

    /**
     * Try to validate the email via POST /api/users/email-validation: should fail (wrong password)
     *
     * @covers \Users\ApiController::emailValidation()
     *
     * @param Entity $user
     */
    #[Test]
    #[Depends('createUser')]
    public function validateEmailWrongEmail(Entity $user): void
    {
        $this->unsetUserId();

        try {
            $client = $this->getHttp();
            $response = $client->post('/api/users/email-validation',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' =>
                        [
                            "email"    => 'NOT-THE-EMAIL@smileagile.io',
                            "password" => self::PASSWORD,
                            'token'    => self::link($user)
                        ]
                ]
            );
            $this->fail('emailValidation() should fail with invalid credentials');
        } catch (\Exception $e) {
            $this->assertEquals(404, $e->getCode());
        }
        $this->resetUserId();
    }

    /**
     * Try to validate the email via POST /api/users/email-validation: should fail (wrong password)
     *
     * @covers \Users\ApiController::emailValidation()
     *
     * @param Entity $user
     */
    #[Test]
    #[Depends('createUser')]
    public function validateEmailWrongPassword(Entity $user): void
    {
        $this->unsetUserId();

        try {
            $client = $this->getHttp();
            $response = $client->post('/api/users/email-validation',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' =>
                        [
                            "email"    => self::EMAIL,
                            "password" => 'NOT-THE-PASSWORD',
                            'token'    => self::link($user)
                        ]
                ]
            );
            $this->fail('emailValidation() should fail with invalid credentials');
        } catch (\Exception $e) {
            $this->assertEquals(404, $e->getCode());
        }
        $this->resetUserId();
    }

    /**
     * Try to validate the email via POST /api/users/email-validation: should fail (not the link's token)
     *
     * @covers \Users\ApiController::emailValidation()
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('createUser')]
    public function validateEmailWrongToken(Entity $user): void
    {
        $this->unsetUserId();

        try {
            $client = $this->getHttp();
            $response = $client->post('/api/users/email-validation',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' =>
                        [
                            "email"    => self::EMAIL,
                            "password" => self::PASSWORD,
                            'token'    => 'INVALID_TOKEN'
                        ]
                ]
            );
            $this->fail('emailValidation() should fail with valid credentials but not the link\'s token');
        } catch (\Exception $e) {
            $this->assertEquals(404, $e->getCode());
        }
        $this->resetUserId();
    }

    /**
     * Activated before its email is validated (the database's `is_active_CHECK`), even with a role: refused, a 422 (an
     * error 500 before), still inactive
     *
     * @param Entity $user
     */
    #[Test]
    #[Depends('createUser')]
    public function activateUserWithEmailNotValidated(Entity $user): void
    {
        Env::getDb()->prepare('INSERT INTO role (user_id, role) VALUES (:id, :role)')->execute(['id' => $user->getId(), 'role' => \Auth\Acl::ROLE_TEAMS_OWNER]);
        try {
            $response = $this->getHttp()->patch('/api/users/' . $user->getUserId(), [
                'json'        => [['op' => 'replace', 'path' => '/is_active', 'value' => '1']],
                'http_errors' => false,
            ]);

            $this->assertEquals(StatusCodeInterface::STATUS_UNPROCESSABLE_ENTITY, $response->getStatusCode());
            $this->assertFalse((new \Users\Mapper(Env::getDb()))->isActive($user->getId()), 'Still inactive');
        } finally {
            (new \Roles\Mapper(Env::getDb()))->deleteByUserId($user->getId());
        }
    }

    /**
     * Validate the email via POST /api/users/email-validation
     *
     * @covers \Users\ApiController::emailValidation()
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('createUser')]
    public function validateEmail(Entity $user): void
    {
        $this->unsetUserId();
        $size = self::logSize();
        $token = self::link($user);

        try {
            $client = $this->getHttp();
            $response = $client->post('/api/users/email-validation',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' =>
                        [
                            'email'    => self::EMAIL,
                            'password' => self::PASSWORD,
                            'token'    => $token
                        ]
                ]
            );
        } catch (\Exception $e) {
            $this->fail("Could not activate email's user: " . $e->getMessage());
        }

        //--- Basic
        $this->assertEquals(204, $response->getStatusCode());
        $this->assertEmpty((string) $response->getBody(), 'No response body expected');

        //--- Now awaiting the activation: the administrators told, once (not at a second validation, a new link)
        $this->assertEquals(['(awaiting, email)'], self::newAccountNotices($size, $user->getUserId()));
        $size = self::logSize();
        $again = $client->post('/api/users/email-validation', ['json' => ['email' => self::EMAIL, 'password' => self::PASSWORD, 'token' => $token], 'http_errors' => false]);
        $this->assertEquals(404, $again->getStatusCode(), 'A link used once');
        $client->post('/api/users/email-validation', ['json' => ['email' => self::EMAIL, 'password' => self::PASSWORD, 'token' => self::link($user)]]);
        $this->assertEquals([], self::newAccountNotices($size, $user->getUserId()), 'Told once');

        $this->resetUserId();
    }

    /**
     * Try to authenticate the user via POST /api/users/auth: should fail
     *
     * @covers \Users\ApiController::auth()
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('createUser')]
    #[Depends('validateEmail')]
    public function unsuccessfulAuthDueToInactive(Entity $user): void
    {
        $this->unsetUserId();

        $client = $this->getHttp();
        try {
            $response = $client->post('/api/users/auth',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' =>
                        [
                            "email"    => self::EMAIL,
                            "password" => self::PASSWORD
                        ]
                ]
            );
            $this->fail("Expected a 416 error ");
        } catch (BadResponseException $e) {
            $this->assertEquals(416, $e->getCode());
            $this->assertStringContainsString('{"location":', $e->getMessage());
        }
        $this->resetUserId();
    }

    /**
     * Activate the user via PATCH /api/users/{user_id:[0-9]+}, fail due to permissions
     *
     * @covers \Users\ApiController::patch()
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('createUser')]
    #[Depends('validateEmail')]
    public function activateUserFailDueToMissingPermissions(Entity $user): void
    {
        $this->unsetUserId();

        $client = $this->getHttp();
        try {
            $response = $client->patch('/api/users/' . $user->getUserId(),
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' =>
                        [
                            [ 'op' => 'replace', 'path' => '/is_active', 'value' => '1' ]
                        ]
                ]
            );
            $this->fail("Expected a 401 error ");
        } catch (BadResponseException $e) {
            $this->assertEquals(401, $e->getCode());
        }
        $this->resetUserId();
    }

    /**
     * Activated without any role (a sign-up by the form has none): refused, a 422, still inactive; once signed in,
     * every page would be refused
     *
     * @param Entity $user
     */
    #[Test]
    #[Depends('createUser')]
    #[Depends('validateEmail')]
    public function activateUserWithoutRole(Entity $user): void
    {
        $response = $this->getHttp()->patch('/api/users/' . $user->getUserId(), [
            'json'        => [['op' => 'replace', 'path' => '/is_active', 'value' => '1']],
            'http_errors' => false,
        ]);

        $this->assertEquals(StatusCodeInterface::STATUS_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        $this->assertFalse((new \Users\Mapper(Env::getDb()))->isActive($user->getId()), 'Still inactive');
    }

    /**
     * The administrator gives it a role (the user form: ticked, submitted)
     *
     * @param Entity $user
     */
    #[Test]
    #[Depends('createUser')]
    #[Depends('activateUserWithoutRole')]
    public function giveRole(Entity $user): void
    {
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $this->setRoles($user, [\Auth\Acl::ROLE_TEAMS_OWNER])->getStatusCode());
        $this->assertSame([\Auth\Acl::ROLE_TEAMS_OWNER], (new \Roles\Mapper(Env::getDb()))->getByUserId($user->getId())->getRoles());
    }

    /**
     * Activate the user via PATCH /api/users/{user_id:[0-9]+}
     *
     * @covers \Users\ApiController::patch()
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('createUser')]
    #[Depends('validateEmail')]
    #[Depends('giveRole')]
    public function activateUser(Entity $user): void
    {
        $client = $this->getHttp();
        try {
            $response = $client->patch('/api/users/' . $user->getUserId(),
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' =>
                        [
                            [ 'op' => 'replace', 'path' => '/is_active', 'value' => '1' ]
                        ]
                ]
            );
        } catch (\Exception $e) {
            $this->fail("Couldn't activate the user: " . $e->getMessage());
        }

        //--- Basic
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        try {
            $entity = new Entity($json);
        } catch (Range $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasProperty('user_id', $entity);
        $this->assertEquals($user->getId(), $entity->getId());
        self::assertNoSecrets($json);
        $this->assertEquals(1, $entity->getIsActive());
    }

    /**
     * Try to authenticate the user via POST /api/users/auth: should fail
     *
     * @covers \Users\ApiController::auth()
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('createUser')]
    #[Depends('activateUser')]
    public function successfulAuth(Entity $user): void
    {
        $this->unsetUserId();
        $mapper = new \Users\Mapper(Env::getDb());
        $before = $mapper->getById($user->getId());

        $client = $this->getHttp();
        try {
            $response = $client->post('/api/users/auth',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' =>
                        [
                            "email"    => self::EMAIL,
                            "password" => self::PASSWORD
                        ]
                ]
            );
        } catch (BadResponseException $e) {
            $this->fail("Cannot authenticate: " . $e->getMessage());
        }

        //--- Basic
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
        $this->assertEmpty((string) $response->getBody(), 'Expected an empty response body');

        $this->assertNotEmpty($client->getCookieJar()->getCookieByName('token')->getValue());
        $this->assertEquals(self::LANGUAGE, $client->getCookieJar()->getCookieByName('lang')->getValue());
        $teams = (new \GuzzleHttp\Client(['base_uri' => 'http://localhost/', 'allow_redirects' => false, 'http_errors' => false]))
            ->get('/views/teams', ['headers' => ['Cookie' => 'token=' . $client->getCookieJar()->getCookieByName('token')->getValue()]]);
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $teams->getStatusCode(), 'Its teams page opens: it has a role. ' . $teams->getHeaderLine('Location'));

        //--- A new uuid: an address given before no longer leads to the account
        $after = $mapper->getById($user->getId());
        $this->assertNotSame($before->getUuid(), $after->getUuid(), 'A new uuid at the sign-in');
        $this->assertSame($before->getUpdatedOn(), $after->getUpdatedOn(), 'updated_on kept');
        $reset = (new \GuzzleHttp\Client(['base_uri' => 'http://localhost/', 'http_errors' => false]))
            ->post('/api/users/reset-password/' . $before->getUuid(), ['json' => ['email' => self::EMAIL, 'password' => self::PASSWORD, 'password_confirm' => self::PASSWORD]]);
        $this->assertSame(StatusCodeInterface::STATUS_UNAUTHORIZED, $reset->getStatusCode(), 'An address given before: unknown');

        $this->resetUserId();
    }

    /**
     * Serial test PATCH /api/users/current: valid and invalid cases
     *
     * @param string $op
     * @param string $path
     * @param string $value
     * @param int $status
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[DataProvider('patchThemeProvider')]
    #[Depends('createUser')]
    #[Depends('successfulAuth')]
    public function patchTheme(string $op, string $path, string $value, int $status, Entity $user): void
    {
        $this->unsetUserId();
        $this->userId = $user->getUserId();

        $client = $this->getHttp();
        try {
            $response = $client->patch('/api/users/current',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' =>
                        [
                            ["op" => $op, "path" => $path, "value" => $value]
                        ]
                ]
            );
            $this->assertEquals($status, $response->getStatusCode());
            $this->assertEmpty((string) $response->getBody(), 'Expected a response body');

            if ($value) {
                $this->assertEquals($value, $client->getCookieJar()->getCookieByName('theme')->getValue());
            } else {
                //--- No cookie, or an empty one (Guzzle >= 7 keeps cookies with an empty value)
                $this->assertEmpty($client->getCookieJar()->getCookieByName('theme')?->getValue());
            }
        } catch (BadResponseException $e) {
            $this->assertEquals($status, $e->getCode());
            $this->assertStringContainsString('{"error":"', $e->getMessage());
        }

        $this->resetUserId();
    }

    /**
     * The theme picked while signed in is kept in the profile: another browser gets it at sign-in; none picked (the
     * system's), no cookie; a guest's choice, its cookie only
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    /**
     * The footer's language, signed in: the pages' (its cookie) and the profile's (the emails, the next sign-in): one
     * language per user; a guest's, its cookie only; the app's languages only, not a vote page's others
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('createUser')]
    #[Depends('successfulAuth')]
    public function theFooterLanguageIsTheProfiles(Entity $user): void
    {
        $mapper = new \Users\Mapper(Env::getDb());
        $browser = fn () => new \GuzzleHttp\Client(
            ['base_uri' => 'http://localhost/', 'allow_redirects' => false, 'http_errors' => false, 'cookies' => true]
        );
        $signIn = function (\GuzzleHttp\Client $client): ?string {
            $response = $client->post('/api/users/auth', ['json' => ['email' => self::EMAIL, 'password' => self::PASSWORD]]);
            $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
            return $client->getConfig('cookies')->getCookieByName('lang')?->getValue();
        };
        $pick = fn (\GuzzleHttp\Client $client, string $language) =>
            $client->patch('/api/users/current', ['json' => [['op' => 'replace', 'path' => '/language', 'value' => $language]]]);

        try {
            //--- Signed in: the cookie and the profile; another browser gets it at the sign-in
            $first = $browser();
            $signIn($first);
            $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $pick($first, 'en-US')->getStatusCode());
            $this->assertSame('en-US', $first->getConfig('cookies')->getCookieByName('lang')?->getValue(), 'The pages');
            $this->assertSame('en-US', $mapper->getById($user->getId())->getLanguage(), 'The profile');
            $this->assertSame('en-US', $signIn($browser()), 'Another browser, at the sign-in');

            //--- Not an app's language (a vote page's German): refused, the profile unchanged
            $this->assertEquals(StatusCodeInterface::STATUS_BAD_REQUEST, $pick($first, 'de-DE')->getStatusCode());
            $this->assertSame('en-US', $mapper->getById($user->getId())->getLanguage());

            //--- A guest: its cookie only
            $guest = $browser();
            $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $pick($guest, 'fr-FR')->getStatusCode());
            $this->assertSame('fr-FR', $guest->getConfig('cookies')->getCookieByName('lang')?->getValue());
            $this->assertSame('en-US', $mapper->getById($user->getId())->getLanguage(), 'A guest: no profile');
        } finally {
            //--- Back to its language, for the other tests
            $mapper->updateLanguage($mapper->getById($user->getId())->setLanguage(self::LANGUAGE));
        }
    }

    /**
     * The theme at the sign-in: a pick made signed out (its marker) wins, saved into the profile (no flip); a cookie
     * left without the marker (f.e. by another user's sign-out) doesn't change the profile; System (none) clears it
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('createUser')]
    #[Depends('successfulAuth')]
    public function aThemePickedSignedOutWinsAtSignIn(Entity $user): void
    {
        $mapper = new \Users\Mapper(Env::getDb());
        $jar = fn () => new \GuzzleHttp\Cookie\CookieJar();
        $client = fn (\GuzzleHttp\Cookie\CookieJar $cookies) => new \GuzzleHttp\Client(
            ['base_uri' => 'http://localhost/', 'allow_redirects' => false, 'http_errors' => false, 'cookies' => $cookies]
        );
        $signIn = function (\GuzzleHttp\Client $browser): \Psr\Http\Message\ResponseInterface {
            $response = $browser->post('/api/users/auth', ['json' => ['email' => self::EMAIL, 'password' => self::PASSWORD]]);
            $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
            return $response;
        };
        $mapper->updateTheme($mapper->getById($user->getId())->setTheme('light'));

        try {
            //--- Picked signed out: the cookie and its marker; at the sign-in, into the profile, the marker gone
            $cookies = $jar();
            $browser = $client($cookies);
            $response = $browser->patch('/api/users/current', ['json' => [['op' => 'replace', 'path' => '/theme', 'value' => 'dark']]]);
            $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
            $this->assertSame('1', $cookies->getCookieByName(\Auth\Session::THEME_GUEST)?->getValue(), 'Marked: a guest\'s pick');
            $signIn($browser);
            $this->assertSame('dark', $mapper->getById($user->getId())->getTheme(), 'The guest\'s pick wins: no flip');
            $this->assertSame('dark', $cookies->getCookieByName('theme')?->getValue());
            $this->assertNull($cookies->getCookieByName(\Auth\Session::THEME_GUEST), 'The marker gone');

            //--- System picked signed out: the profile's none
            $cookies = $jar();
            $browser = $client($cookies);
            $browser->patch('/api/users/current', ['json' => [['op' => 'replace', 'path' => '/theme', 'value' => '']]]);
            $signIn($browser);
            $this->assertNull($mapper->getById($user->getId())->getTheme(), 'System: none');

            //--- A cookie left without the marker (another user's sign-out): the profile unchanged; System clears it
            $response = $signIn($client(\GuzzleHttp\Cookie\CookieJar::fromArray(['theme' => 'light'], 'localhost')));
            $this->assertNull($mapper->getById($user->getId())->getTheme(), 'Not a pick: the profile unchanged');
            //--- The response's own cookie, expired (a jar keeps a cookie set by hand: as logout(), the header checked)
            $expired = array_filter($response->getHeader('Set-Cookie'), fn (string $header): bool => str_starts_with($header, 'theme='));
            $this->assertCount(1, $expired);
            $this->assertTrue(\GuzzleHttp\Cookie\SetCookie::fromString((string) current($expired))->isExpired(), 'System: the cookie left cleared');
        } finally {
            $mapper->updateTheme($mapper->getById($user->getId())->setTheme(null));
        }
    }

    #[Test]
    #[Depends('createUser')]
    #[Depends('successfulAuth')]
    public function theThemeFollowsTheUserAtSignIn(Entity $user): void
    {
        $mapper = new \Users\Mapper(Env::getDb());
        //--- A browser of its own, signed in by the password: its cookies, the theme's
        $browser = fn () => new \GuzzleHttp\Client(
            ['base_uri' => 'http://localhost/', 'allow_redirects' => false, 'http_errors' => false, 'cookies' => true]
        );
        $signIn = function (\GuzzleHttp\Client $client): ?string {
            $response = $client->post('/api/users/auth', ['json' => ['email' => self::EMAIL, 'password' => self::PASSWORD]]);
            $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
            return $client->getConfig('cookies')->getCookieByName('theme')?->getValue();
        };
        $pick = function (\GuzzleHttp\Client $client, string $theme): void {
            $response = $client->patch('/api/users/current', ['json' => [['op' => 'replace', 'path' => '/theme', 'value' => $theme]]]);
            $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
        };

        //--- Picked in a browser: in the profile, then in another browser at sign-in
        $first = $browser();
        $signIn($first);
        $pick($first, 'dark');
        $this->assertSame('dark', $mapper->getById($user->getId())->getTheme(), 'Kept in the profile');
        $this->assertSame('dark', $signIn($browser()), 'Another browser gets it at sign-in');

        //--- Back to the system's: none in the profile, no cookie at sign-in
        $pick($first, '');
        $this->assertNull($mapper->getById($user->getId())->getTheme());
        $this->assertNull($signIn($browser()), 'None picked: no theme cookie');

        //--- A guest's choice: its cookie only, no profile changed
        $guest = $browser();
        $pick($guest, 'light');
        $this->assertSame('light', $guest->getConfig('cookies')->getCookieByName('theme')?->getValue());
        $this->assertNull($mapper->getById($user->getId())->getTheme(), 'A guest: no profile');
    }

    /**
     * Logout via DELETE /api/users/auth
     *
     * @covers \Users\ApiController::logout()
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('createUser')]
    #[Depends('successfulAuth')]
    public function logout(Entity $user): void
    {
        $this->unsetUserId();
        $this->userId = $user->getUserId();

        $client = $this->getHttp();
        try {
            $response = $client->delete('/api/users/auth',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' =>
                        [
                            "email"    => self::EMAIL,
                            "password" => self::PASSWORD
                        ]
                ]
            );
        } catch (BadResponseException $e) {
            $this->fail("Cannot logout: " . $e->getMessage());
        }

        //--- Basic
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
        $this->assertEmpty((string) $response->getBody(), 'Expected an empty response body');

        //--- The cookies expired by the response, so removed from the client's jar (Guzzle drops an expired cookie)
        $setCookies = [];
        foreach ($response->getHeader('Set-Cookie') as $header) {
            $cookie = \GuzzleHttp\Cookie\SetCookie::fromString($header);
            $setCookies[$cookie->getName()] = $cookie;
        }
        foreach (['token', 'lang'] as $name) {
            $this->assertArrayHasKey($name, $setCookies, "$name: set by the logout");
            $this->assertEquals('deleted', $setCookies[$name]->getValue(), $name);
            $this->assertTrue($setCookies[$name]->isExpired(), "$name: expired");
            $this->assertNull($client->getCookieJar()->getCookieByName($name), "$name: no longer in the jar");
        }

        $this->resetUserId();
    }

    /**
     * POST /api/users/forgotten-password: 204 without any body, for a known email as for an unknown one; the reset uuid
     * only goes by email
     *
     * @param Entity $user
     */
    #[Test]
    #[Depends('createUser')]
    public function forgottenPassword(Entity $user): void
    {
        $mapper = new \Users\Mapper(\Core\Env::getDb());
        $uuidBefore = $mapper->getById($user->getId())->getUuid();
        $client = new \GuzzleHttp\Client(['base_uri' => 'http://localhost/', 'http_errors' => false]);

        foreach ([$user->getEmail(), 'nobody-' . bin2hex(random_bytes(4)) . '@example.com'] as $email) {
            $response = $client->post('/api/users/forgotten-password', ['json' => ['email' => $email]]);
            $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode(), $email);
            $this->assertEquals('', (string) $response->getBody(), "$email: no body");
        }

        $uuidAfter = $mapper->getById($user->getId())->getUuid();
        $this->assertNotEquals($uuidBefore, $uuidAfter, 'A new reset uuid, sent by email only');
    }

    /**
     * Test DELETE /users/{user_id}: Fails due to missing permissions
     *
     * @covers \Users\ApiController::delete()
     *
     * @param Entity $user
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('createUser')]
    public function deleteUserFailsDueToPermissions(Entity $user): void
    {
        $this->unsetUserId();
        $this->userId = $user->getUserId();

        try {
            $response = $this->getHttp()->delete('/api/users/' . $user->getId());
            $this->fail('Expected a 403 error');
        } catch (ClientException $e) {
            $this->assertEquals(403, $e->getCode());
        }

        $this->resetUserId();
    }

    /**
     * Test DELETE /users/{user_id}: fail on active user
     *
     * @covers \Users\ApiController::delete()
     *
     * @param Entity $user
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('createUser')]
    public function deleteActiveUser(Entity $user): void
    {
        try {
            $response = $this->getHttp()->delete('/api/users/' . $user->getId());
            $this->fail('422 expected when deleting an active user');
        } catch (ClientException $e) {
            $this->assertEquals(422, $e->getCode());
        }
    }

    /**
     * Active, its last role unticked (the user form): refused, a 422, its role kept; once signed in, every page would be
     * refused
     *
     * @param Entity $user
     */
    #[Test]
    #[Depends('createUser')]
    #[Depends('activateUser')]
    public function removeLastRoleWhileActive(Entity $user): void
    {
        $this->assertEquals(StatusCodeInterface::STATUS_UNPROCESSABLE_ENTITY, $this->setRoles($user, [])->getStatusCode());
        $this->assertSame([\Auth\Acl::ROLE_TEAMS_OWNER], (new \Roles\Mapper(Env::getDb()))->getByUserId($user->getId())->getRoles(), 'Its role kept');
    }

    /**
     * Inactivate the user via PATCH /api/users/{user_id:[0-9]+}
     *
     * @covers \Users\ApiController::patch()
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('createUser')]
    #[Depends('validateEmail')]
    public function inactivateUser(Entity $user): void
    {
        $client = $this->getHttp();
        try {
            $response = $client->patch('/api/users/' . $user->getUserId(),
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' =>
                        [
                            [ 'op' => 'replace', 'path' => '/is_active', 'value' => '0' ]
                        ]
                ]
            );
        } catch (\Exception $e) {
            $this->fail("Couldn't activate the user: " . $e->getMessage());
        }

        //--- Basic
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        try {
            $entity = new Entity($json);
        } catch (Range $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasProperty('user_id', $entity);
        $this->assertEquals($user->getId(), $entity->getId());
        self::assertNoSecrets($json);
        $this->assertEquals(0, $entity->getIsActive());
    }

    /**
     * Inactive, its roles removed: it can be deleted
     *
     * @param Entity $user
     */
    #[Test]
    #[Depends('createUser')]
    #[Depends('inactivateUser')]
    public function removeRoles(Entity $user): void
    {
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $this->setRoles($user, [])->getStatusCode());
        $this->assertCount(0, (new \Roles\Mapper(Env::getDb()))->getByUserId($user->getId()));
    }

    /**
     * Test DELETE /users/{user_id}
     *
     * @covers \Users\ApiController::delete()
     *
     * @param Entity $user
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('createUser')]
    #[Depends('removeRoles')]
    public function deleteUser(Entity $user): void
    {
        $response = $this->getHttp()->delete('/api/users/' . $user->getId());
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
    }

    /**
     * PUT /api/users/{id} as the administrator: the user form, its roles ticked
     *
     * @param Entity $user
     * @param string[] $roles
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    private function setRoles(Entity $user, array $roles): \Psr\Http\Message\ResponseInterface
    {
        return $this->getHttp()->put('/api/users/' . $user->getUserId(), [
            'json'        => ['email' => self::EMAIL, 'firstname' => self::$user['firstname'], 'lastname' => self::$user['lastname'], 'roles' => $roles],
            'http_errors' => false,
        ]);
    }

    /**
     * Create a Users: POST /api/users
     *
     * @param Entity $user
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     * @throws ClientException An answer 4xx but 400 (f.e. 409: the email used)
     */
    private function postUser(Entity $user): Entity
    {
        try {
            $response = $this->getHttp()->post(
                '/api/users',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => self::$user
                ]
            );

            //--- Basic
            $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
            $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

            //--- Check the body is valid
            $json = @json_decode((string) $response->getBody(), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->fail('Expected a valid JSON');
            }
        } catch (ClientException $e) {
            if ($e->getCode() !== 400) {
                throw $e;
            }

            //--- Check the body is valid
            $json = @json_decode($e->getMessage(), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->fail('Expected a valid JSON');
            }
        }

        //--- Never the secrets: the uuid only goes by email (to validate it), the hash never leaves
        self::assertNoSecrets($json);
        $this->assertIsInt($json['user_id'] ?? null, 'user_id is supposed to be an INT');

        //--- The user as saved, f.e. its uuid, as the validation email gives it
        $entity = (new \Users\Mapper(\Core\Env::getDb()))->getById($json['user_id']);
        $this->assertNotEmpty($entity->getUuid());

        $this->assertEquals($user->getEmail(), $entity->getEmail());
        try {
            $this->assertTrue($entity->checkPassword(self::PASSWORD), 'Password is not valid');
        } catch (\Core\Exception\Env $e) {
            $this->fail('Env: ' . $e->getMessage());
        }

        $this->assertEquals($user->getFirstname(), $entity->getFirstname());
        $this->assertEquals($user->getMiddlename(), $entity->getMiddlename());
        $this->assertEquals($user->getLastname(), $entity->getLastname());

        $this->assertEquals($user->getLanguage(), $entity->getLanguage());
        $this->assertEquals($user->getIsSharingTeamsWithPeers(), $entity->getIsSharingTeamsWithPeers());
        $this->assertEquals($user->getIsSharingTeamsAcrossOrg(), $entity->getIsSharingTeamsAcrossOrg());

        return $entity;
    }

    /**
     * A user sent to a client never contains the secrets
     *
     * @param array $json
     */
    private static function assertNoSecrets(array $json): void
    {
        foreach (Entity::SECRET_FIELDS as $secret) {
            self::assertArrayNotHasKey($secret, $json, "No \"$secret\" in a user sent to a client");
        }
    }


    /**
     * A confirmation link's token for the account, as Resend gets one (the previous one no longer valid)
     *
     * @param Entity $user
     *
     * @return string
     */
    private static function link(Entity $user): string
    {
        return (new \Users\EmailConfirmation(Env::getDb()))->issue($user->getId());
    }

}
