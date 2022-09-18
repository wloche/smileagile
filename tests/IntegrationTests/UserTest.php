<?php
/**
 * Class UserTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Core\Env;
use Core\Exception\Range;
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

    private const EMAIL = 'unittest@smileagile.io';
    private const PASSWORD = 'un!++3$t';

    private static array $user = [
        'email'    => self::EMAIL,
        'firstname' => 'Unit',
        'middlename' => 'MiddleName',
        'lastname' => 'TEST',
        'password' => self::PASSWORD,
        'password_confirm' => self::PASSWORD,
//        'language' => 'fr-FR',
        'plan'     => 'beta',
//        'is_sharing_teams_with_peers' => true,
//        'is_sharing_teams_across_org' => true,
    ];

    /**
     * patch theme provider
     *
     * @return array
     */
    public function patchThemeProvider(): array
    {
        return [
            ['replace', '/theme', 'dark', 204],          // valid theme
            ['replace', '/theme', 'light', 204],         // valid theme
            ['replace', '/theme', '', 204],              // removing user's choice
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
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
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
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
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
     * @test
     * @depends createUser
     *
     * @param Entity $user
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    public function unsuccessfulAuth(Entity $user)
    {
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
//            $this->assertEquals(200, $response->getStatusCode());
//            $this->assertEmpty((string) $response->getBody(), 'Expected a response body');
//            $this->assertEquals($value, $client->getCookieJar()->getCookieByName('theme')->getValue());
        } catch (BadResponseException $e) {
            $this->assertEquals(404, $e->getCode());
            $this->assertStringContainsString('{"error":"Credentials error', $e->getMessage());
        }
    }

    /**
     * Test DELETE /users/{user_id}
     *
     * @use Env::isDev() to check whether the delete is authorized
     *
     * @test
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
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot delete users by Env settings');
        }
        $response = $this->getHttp()->delete('/api/users/' . $user->getId());
        $this->assertEquals(204, $response->getStatusCode());
    }



    /**
     * Create a Users: POST /api/users
     *
     * @param Entity $user
     * @return Entity
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    private function postUser(Entity $user): ?Entity
    {
        try {
            $response = $this->getHttp()->post(
                '/api/users',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => $user->toArray(false)
                ]
            );

            //--- Basic
            $this->assertEquals(201, $response->getStatusCode());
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
//        $this->assertTrue($entity->checkPassword(self::PASSWORD));

        $this->assertEquals($user->getFirstname(), $entity->getFirstname());
        $this->assertEquals($user->getMiddlename(), $entity->getMiddlename());
        $this->assertEquals($user->getLastname(), $entity->getLastname());

        $this->assertEquals($user->getLanguage(), $entity->getLanguage());
        $this->assertEquals($user->getIsSharingTeamsWithPeers(), $entity->getIsSharingTeamsWithPeers());
        $this->assertEquals($user->getIsSharingTeamsAcrossOrg(), $entity->getIsSharingTeamsAcrossOrg());


//        $this->assertTrue($entity->checkPassword(self::PASSWORD), 'Password is not valid');

        return $entity;
    }

    /**
     * Serial test POST /api/users/current: valid and invalid cases
     *
     * @test
     *
     * @param string $op
     * @param string $path
     * @param string $value
     * @param int $status
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
//    public function successfulAuth(string $op, string $path, string $value, int $status)
//    {
//        $client = $this->getHttp();
//        try {
//            $response = $client->post('/api/users/auth',
//                [
//                    'headers' => ['Content-Type' => 'application/json'],
//                    'json' =>
//                        [
//                            ["op" => $op, "path" => $path, "value" => $value]
//                        ]
//                ]
//            );
//            $this->assertEquals($status, $response->getStatusCode());
//            $this->assertEmpty((string) $response->getBody(), 'Expected a response body');
//
//            if ($value) {
//                $this->assertEquals($value, $client->getCookieJar()->getCookieByName('theme')->getValue());
//            } else {
//                $this->assertNull($client->getCookieJar()->getCookieByName('theme'));
//            }
//        } catch (BadResponseException $e) {
//            $this->assertEquals($status, $e->getCode());
//            $this->assertStringContainsString('{"error":"', $e->getMessage());
//        }
//    }

    /**
     * Serial test PATCH /api/users/current: valid and invalid cases
     *
     * @test
     * @dataProvider patchThemeProvider
     *
     * @param string $op
     * @param string $path
     * @param string $value
     * @param int $status
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    public function patchTheme(string $op, string $path, string $value, int $status)
    {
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
    }

}