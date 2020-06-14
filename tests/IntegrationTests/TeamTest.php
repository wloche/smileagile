<?php
/**
 * Class TeamTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\ClientException;
use Teams\Entity;
use \Core\Exception\Range;
use \Core\Env;
use Tests\Core\IntegrationTest;

/**
 * Class TeamTest
 *
 * @package Tests\IntegrationTests
 */
class TeamTest extends IntegrationTest
{

    /** @var int User Id to be used for the tests */
    protected $_userId = 1;

    /** @var string Team name for tests */
    private const TEAM_NAME = 'UnitTest';

    /**
     * Test POST /teams
     *
     * @test
     *
     * @return Entity
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    public function postTeam(): Entity
    {
        return $this->postOneTeam(self::getTeamName());
    }

    /**
     * Test POST /teams (again, expect a 409)
     *
     * @test
     * @depends postTeam
     * @param Entity $team
     * @return Entity
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    public function postDupedTeam($team): Entity
    {
        return $this->postOneTeam(self::getTeamName());
    }

    /**
     * Test DELETE /teams/{team_id}
     *
     * @use Env::isDev() to check whether the delete is authorized
     *
     * @test
     * @depends postDupedTeam
     *
     * @param Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     *
     */
    public function deleteDupedTeam($team): void
    {
        if (!Env::isDev()) {
            $this->markTestSkipped('Cannot delete teams by Env settings');
        }
        $response = $this->getHttp()->delete('/api/teams/' . $team->getId());
        $this->assertEquals(204, $response->getStatusCode());
    }

    /**
     * Test GET /teams
     *
     * @test
     * @depends postTeam
     *
     * @param Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    public function getTeams($team): void
    {
        $response = $this->getHttp()->get('/api/teams');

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
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    public function getOneTeam($team): void
    {
        $response = $this->getHttp()->get('/api/teams/' . $team->getId());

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
     * @use Env::isDev() to check whether the delete is authorized
     *
     * @test
     * @depends postTeam
     *
     * @param Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     *
     */
    public function deleteTeam($team): void
    {
        if (!Env::isDev()) {
            $this->markTestSkipped('Cannot delete teams by Env settings');
        }
        $response = $this->getHttp()->delete('/api/teams/' . $team->getId());
        $this->assertEquals(204, $response->getStatusCode());
    }

    /**
     * Test DELETE /teams/{team_id} (again, expect a 404)
     *
     * @use Env::isDev() to check whether the delete is authorized
     *
     * @test
     * @depends postTeam
     *
     * @param Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     *
     */
    public function reDeleteTeam($team): void
    {
        if (!Env::isDev()) {
            $this->markTestSkipped('Cannot delete teams by Env settings');
        }
        try {
            $response = $this->getHttp()->delete('/api/teams/' . $team->getId());
            $this->fail('Expected GuzzleHttp\Exception\ClientException');
        } catch (ClientException $e) {
            $this->assertEquals(404, $e->getCode(), 'A Not Found should have been raised');
        }
    }

    /**
     * Get the team test's name
     *
     * @return string
     */
    public static function getTeamName(): string
    {
        return self::TEAM_NAME;
    }

    /**
     * @return Entity
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    private function postOneTeam($name)
    {
        try {
            $response = $this->getHttp()->post(
                '/api/teams',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => ['name' => $name]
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

        $this->assertObjectNotHasAttribute('user_id', $team);

        $this->assertObjectHasAttribute('uuid', $team);
        $this->assertNotEmpty($team->getUuid());

        $this->assertObjectHasAttribute('name', $team);
        $this->assertEquals(self::getTeamName(), $team->getName());

        return $team;
    }

}