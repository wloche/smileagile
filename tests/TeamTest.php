<?php
/**
 * Class HealthTest
 *
 * @package IntegrationTests
 */

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\ClientException;
use Teams\Entity;
use \Core\Exception\Range;
use \Core\Env;

/**
 * Class HealthTest
 *
 * @package IntegrationTests
 */
class TeamTest extends PHPUnit\Framework\TestCase
{
    /** @var HttpClient Guzzle Http client */
    private $http;

    /** @var int User Id */
    private $userId = 1;
    /** @var string Team name for tests */
    private $teamName = 'UnitTest';

    /**
     * This method is called before each test
     */
    public function setUp()
    {
        $this->http = new HttpClient(['base_uri' => 'http://localhost/']);
    }

    /**
     * This method is called after each test
     */
    public function tearDown()
    {
        $this->http = null;
    }

    /**
     * Test POST /teams
     *
     * @test
     *
     * @return Entity
     */
    public function postTeam(): Entity
    {
        try {
            $response = $this->http->post('/teams',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => ['user_id' => $this->userId, 'name' => $this->teamName]
                ]
            );
        } catch (ClientException $e) {
            $this->fail('Cannot create a team: ' . $e->getMessage());
        }

        //--- Basic
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        try {
            $team = new Entity($json);
        } catch (Range $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasAttribute('team_id', $team);
        $this->assertIsInt($team->getId(), 'team_id is supposed to be an INT');

        $this->assertObjectHasAttribute('user_id', $team);
        $this->assertIsInt($team->getUserId(), 'user_id is supposed to be an INT');
        $this->assertEquals($this->userId, $team->getUserId());

        $this->assertObjectHasAttribute('uuid', $team);
        $this->assertNotEmpty($team->getUuid());

        $this->assertObjectHasAttribute('name', $team);
        $this->assertEquals($this->teamName, $team->getName());

        return $team;
    }

    /**
     * Test POST /teams (again, expect a 409)
     *
     * @test
     * @depends postTeam
     *
     * @param Entity $team
     */
    public function rePostTeam($team): void
    {
        try {
            $this->http->post('/teams',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => ['user_id' => $this->userId, 'name' => $team->getName()]
                ]
            );
            $this->fail('Expected GuzzleHttp\Exception\ClientException');
        } catch (ClientException $e) {
            $this->assertEquals(409, $e->getCode(), 'A conflict should have been raised');
        }
    }

    /**
     * Test GET /teams
     *
     * @test
     * @depends postTeam
     *
     * @param Entity $team
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function getTeams($team): void
    {
        $response = $this->http->get('/teams');

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        /** @var Entity $item */
        $matchFound = false;
        foreach ($json as $item) {
            try {
                $actualTeam = new Entity($item);
                if ($actualTeam->getName() === $team->getName()) {
                    $matchFound = true;
                }
            } catch (Range $e) {
                $this->fail('Not a valid JSON: ' . $e->getMessage());
            }
        }

        $this->assertTrue($matchFound, 'Could not find the created team');
    }

    /**
     * Test GET /teams/{team_id}
     *
     * @test
     * @depends postTeam
     *
     * @param Entity $team
     */
    public function getOneTeam($team): void
    {
        $response = $this->http->get('/teams/' . $team->getId());

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        try {
            $actualTeam = new Entity($json);
        } catch (\Core\Exception\Range $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }
        $this->assertEquals($actualTeam, $team, 'Created team and returned one via GET are not equal');
    }

    /**
     * Test DELETE /teams/{team_id}
     *
     * @test
     * @depends postTeam
     *
     * @uses Env::isDev() to check wether the delete is authorized
     *
     * @param Entity $team
     */
    public function deleteTeam($team): void
    {
        if (!Env::isDev()) {
            $this->markTestSkipped('Cannot delete teams by Env settings');
        }
        $response = $this->http->delete('/teams/' . $team->getId());
        $this->assertEquals(204, $response->getStatusCode());
    }

    /**
     * Test DELETE /teams/{team_id} (again, expect a 404)
     *
     * @test
     * @depends postTeam
     *
     * @uses Env::isDev() to check wether the delete is authorized
     *
     * @param Entity $team
     */
    public function reDeleteTeam($team): void
    {
        if (!Env::isDev()) {
            $this->markTestSkipped('Cannot delete teams by Env settings');
        }
        try {
            $response = $this->http->delete('/teams/' . $team->getId());
            $this->fail('Expected GuzzleHttp\Exception\ClientException');
        } catch (ClientException $e) {
            $this->assertEquals(404, $e->getCode(), 'A Not Found should have been raised');
        }
    }

}