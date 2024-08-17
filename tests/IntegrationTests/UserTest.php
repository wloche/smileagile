<?php
/**
 * Class UserTest
 *
 * @package Tests\IntegrationTests
 */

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

/**
 * Class UserTest
 *
 * @package Tests\IntegrationTests
 */
class UserTest extends IntegrationTest
{
    /** Generic Check Pages Are Accessible test */
    use CheckPagesAreAccessibleTrait;

    /** @var int User Id to be used for the tests */
    protected $_userId = 1;

    /** @var string[][] Accessible Pages */
    private const ACCESSIBLE_PAGES_PROVIDER = [
        ['/views/users', true],        // Protected page
        ['/views/users', false, true], // Should pass with current user_id
    ];

    /** @var string Email */
    private const EMAIL = 'unittest@smileagile.io';
    /** @var string Password */
    private const PASSWORD = 's3cr3t-pwd';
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
     * @test
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function createUser(): Entity
    {
        return $this->postUser(new Entity(self::$user));
    }

    /**
     * Test POST /teams (again, expected to work just fine!!)
     *
     * @test
     * @depends createUser
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function createUserAgain(Entity $user)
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
     * @test
     * @depends createUser
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function unsuccessfulAuthDueToEmail(Entity $user)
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
            $this->assertStringContainsString('{"location":', $e->getMessage());
        }
        $this->resetUserId();
    }

    /**
     * Try to validate the email via POST /api/users/email-validation: should fail (wrong password)
     *
     * @covers \Users\ApiController::emailValidation()
     *
     * @test
     * @depends createUser
     *
     * @param Entity $user
     */
    public function validateEmailWrongEmail(Entity $user)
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
                            'uuid'     => $user->getUuid()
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
     * @test
     * @depends createUser
     *
     * @param Entity $user
     */
    public function validateEmailWrongPassword(Entity $user)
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
                            'uuid'     => $user->getUuid()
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
     * Try to validate the email via POST /api/users/email-validation: should fail (wrong UUID)
     *
     * @covers \Users\ApiController::emailValidation()
     *
     * @test
     * @depends createUser
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function validateEmailWrongUuid(Entity $user)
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
                            'uuid'     => 'INVALID_UUID'
                        ]
                ]
            );
            $this->fail('emailValidation() should fail with valid credentials but wrong UUID');
        } catch (\Exception $e) {
            $this->assertEquals(404, $e->getCode());
        }
        $this->resetUserId();
    }

    /**
     * Validate the email via POST /api/users/email-validation
     *
     * @covers \Users\ApiController::emailValidation()
     *
     * @test
     * @depends createUser
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function validateEmail(Entity $user)
    {
        $this->unsetUserId();

        try {
            $client = $this->getHttp();
            $response = $client->post('/api/users/email-validation',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' =>
                        [
                            'email'    => self::EMAIL,
                            'password' => self::PASSWORD,
                            'uuid'     => $user->getUuid()
                        ]
                ]
            );
        } catch (\Exception $e) {
            $this->fail("Could not activate email's user: " . $e->getMessage());
        }

        //--- Basic
        $this->assertEquals(204, $response->getStatusCode());
        $this->assertEmpty((string) $response->getBody(), 'No response body expected');

        $this->resetUserId();
    }

    /**
     * Try to authenticate the user via POST /api/users/auth: should fail
     *
     * @covers \Users\ApiController::auth()
     *
     * @test
     * @depends createUser
     * @depends validateEmail
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function unsuccessfulAuthDueToInactive(Entity $user)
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
     * @test
     * @depends createUser
     * @depends validateEmail
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function activateUserFailDueToMissingPermissions(Entity $user)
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
     * Activate the user via PATCH /api/users/{user_id:[0-9]+}
     *
     * @covers \Users\ApiController::patch()
     *
     * @test
     * @depends createUser
     * @depends validateEmail
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function activateUser(Entity $user)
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
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        try {
            $entity = new Entity($json);
        } catch (Range $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasAttribute('user_id', $entity);
        $this->assertEquals($user->getId(), $entity->getId());
        $this->assertEquals($user->getUuid(), $entity->getUuid());
        $this->assertEquals(1, $entity->getIsActive());
    }

    /**
     * Try to authenticate the user via POST /api/users/auth: should fail
     *
     * @covers \Users\ApiController::auth()
     *
     * @test
     * @depends createUser
     * @depends activateUser
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function successfulAuth(Entity $user)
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
        } catch (BadResponseException $e) {
            $this->fail("Cannot authenticate: " . $e->getMessage());
        }

        //--- Basic
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
        $this->assertEmpty((string) $response->getBody(), 'Expected an empty response body');

        $this->assertNotEmpty($client->getCookieJar()->getCookieByName('token')->getValue());
        $this->assertEquals(self::LANGUAGE, $client->getCookieJar()->getCookieByName('lang')->getValue());

        $this->resetUserId();
    }

    /**
     * Serial test PATCH /api/users/current: valid and invalid cases
     *
     * @test
     * @dataProvider patchThemeProvider
     * @depends createUser
     * @depends successfulAuth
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
    public function patchTheme(string $op, string $path, string $value, int $status, Entity $user)
    {
        $this->unsetUserId();
        $this->_userId = $user->getUserId();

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
                $this->assertNull($client->getCookieJar()->getCookieByName('theme'));
            }
        } catch (BadResponseException $e) {
            $this->assertEquals($status, $e->getCode());
            $this->assertStringContainsString('{"error":"', $e->getMessage());
        }

        $this->resetUserId();
    }

    /**
     * Logout via DELETE /api/users/auth
     *
     * @covers \Users\ApiController::logout()
     *
     * @test
     * @depends createUser
     * @depends successfulAuth
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function logout(Entity $user)
    {
        $this->unsetUserId();
        $this->_userId = $user->getUserId();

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
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
        $this->assertEmpty((string) $response->getBody(), 'Expected an empty response body');

        $this->assertEquals('deleted', $client->getCookieJar()->getCookieByName('token')->getValue());
        $this->assertEquals('deleted', $client->getCookieJar()->getCookieByName('lang')->getValue());

        $this->resetUserId();
    }

    /**
     * Test DELETE /users/{user_id}: Fails due to missing permissions
     *
     * @test
     * @covers \Users\ApiController::delete()
     * @depends createUser
     *
     * @param Entity $user
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function deleteUserFailsDueToPermissions(Entity $user): void
    {
        $this->unsetUserId();
        $this->_userId = $user->getUserId();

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
     * @test
     * @covers \Users\ApiController::delete()
     * @depends createUser
     *
     * @param Entity $user
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     *
     */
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
     * Inactivate the user via PATCH /api/users/{user_id:[0-9]+}
     *
     * @covers \Users\ApiController::patch()
     *
     * @test
     * @depends createUser
     * @depends validateEmail
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function inactivateUser(Entity $user)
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
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        try {
            $entity = new Entity($json);
        } catch (Range $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasAttribute('user_id', $entity);
        $this->assertEquals($user->getId(), $entity->getId());
        $this->assertEquals($user->getUuid(), $entity->getUuid());
        $this->assertEquals(0, $entity->getIsActive());
    }

    /**
     * Test DELETE /users/{user_id}
     *
     * @test
     * @covers \Users\ApiController::delete()
     * @depends createUser
     *
     * @param Entity $user
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     *
     */
    public function deleteUser(Entity $user): void
    {
        $response = $this->getHttp()->delete('/api/users/' . $user->getId());
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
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
     */
    private function postUser(Entity $user): ?Entity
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
            $json = @json_decode($response->getBody(), true);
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

        try {
            $entity = new Entity($json);
        } catch (Range $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasAttribute('user_id', $entity);
        $this->assertIsInt($entity->getId(), 'user_id is supposed to be an INT');

        $this->assertObjectHasAttribute('uuid', $entity);
        $this->assertNotEmpty($entity->getUuid());

        $this->assertEquals($user->getEmail(), $entity->getEmail());
        try {
            $this->assertTrue($entity->checkPassword(self::PASSWORD), 'Password is not valid');
        } catch (\Core\Exception\Env $e) {
            $this->fail('Env: ' . $e->getMessage());
        } catch (Runtime $e) {
            $this->fail('Runtime: ' . $e->getMessage());
        }

        $this->assertEquals($user->getFirstname(), $entity->getFirstname());
        $this->assertEquals($user->getMiddlename(), $entity->getMiddlename());
        $this->assertEquals($user->getLastname(), $entity->getLastname());

        $this->assertEquals($user->getLanguage(), $entity->getLanguage());
        $this->assertEquals($user->getIsSharingTeamsWithPeers(), $entity->getIsSharingTeamsWithPeers());
        $this->assertEquals($user->getIsSharingTeamsAcrossOrg(), $entity->getIsSharingTeamsAcrossOrg());

        return $entity;
    }

}