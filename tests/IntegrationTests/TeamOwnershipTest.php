<?php
/**
 * Class TeamOwnershipTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Auth\Acl;
use Core\Exception\Runtime;
use GuzzleHttp\Exception\ClientException;

use Teams\Entity as TeamsEntity;
use Ownership\Entity as OwnershipEntity;
use Ownership\Entities as OwnershipEntities;
use \Core\Exception\Range;
use \Core\Env;

use Tests\Core\IntegrationTest;

/**
 * Class TeamOwnershipTest
 *
 * @package Tests\IntegrationTests
 */
class TeamOwnershipTest extends IntegrationTest
{

    private const RESOURCE = Acl::RESOURCE_TEAMS;

    /** @var int User Id to be used for the tests */
    protected $_userId = 1;

    /** @var string Team name for tests */
    private const TEAM_NAME = 'UnitTest';

    /**
     * Test POST /teams
     *
     * @test
     *
     * @return TeamsEntity
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    public function postTeam(): TeamsEntity
    {
        return $this->postOneTeam(self::getTeamName());
    }

    /**
     * Check only the initial owner
     *
     * @test
     * @depends postTeam
     *
     * @param TeamsEntity $team
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\NotFound
     */
    public function getOwnership1(TeamsEntity $team)
    {
        $ownershipEntities = $this->getOwnership($team);
        $this->assertCount(1, $ownershipEntities, "Expected only 1 ownership");

        /** @var $ownershipEntity OwnershipEntity */
        $ownershipEntity = $ownershipEntities->current();
        $this->checkOwnership($ownershipEntity, $team, $this->_userId);
    }

    /**
     * Test POST /api/teams/{team_id}/ownership
     *
     * @test
     * @depends postTeam
     *
     * @param TeamsEntity $team
     * @return OwnershipEntity
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\NotFound
     */
    public function addOwnership(TeamsEntity $team): OwnershipEntity
    {
        $user_id = 2;

        try {
            $response = $this->getHttp()->post(
                "/api/teams/{$team->getTeamId()}/ownership",
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => [
                        'user_id'         => $user_id,
                        'resource'        => self::RESOURCE,
                        'team_id'         => $team->getId(),
                        'organization_id' => null
                    ]
                ]
            );
        } catch (ClientException $e) {
            $this->fail('Cannot create a ownership: ' . $e->getMessage());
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
            $ownership = new OwnershipEntity($json);
        } catch (Range $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
            $ownership = null;
        } catch (Runtime $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
            $ownership = null;
        }

        $this->checkOwnership($ownership, $team, $user_id);
        return $ownership;
    }

    /**
     * Check there are 2 owners
     *
     * @test
     * @depends postTeam
     *
     * @param TeamsEntity $team
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\NotFound
     */
    public function getOwnership2(TeamsEntity $team)
    {
        $ownershipEntities = $this->getOwnership($team);
        $this->assertCount(2, $ownershipEntities, "Expected only 1 ownership");

        $this->checkOwnership($ownershipEntities->current(), $team, $this->_userId);
        $this->checkOwnership($ownershipEntities->next(), $team, 2);
    }

    /**
     * Test POST /api/teams/{team_id}/ownership
     *
     * @test
     * @depends postTeam
     * @depends addOwnership
     */
    public function deleteOwnership(TeamsEntity $team, OwnershipEntity $ownership)
    {
        try {
            $response = $this->getHttp()->delete(
                "/api/teams/{$team->getTeamId()}/ownership/{$ownership->getOwnershipId()}"
            );
        } catch (ClientException $e) {
            $this->fail('Cannot delete an ownership: ' . $e->getMessage());
        }

        //--- Basic
        $this->assertEquals(204, $response->getStatusCode());
        $this->assertEmpty((string) $response->getBody(), 'A response body is not expected');
    }

    /**
     * Check only the initial owner is alone again
     *
     * @test
     * @depends postTeam
     *
     * @param TeamsEntity $team
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\NotFound
     */
    public function getOwnership3(TeamsEntity $team)
    {
        $ownershipEntities = $this->getOwnership($team);

        $this->assertCount(1, $ownershipEntities, "Expected only 1 ownership");

        /** @var $ownershipEntity OwnershipEntity */
        $ownershipEntity = $ownershipEntities->current();
        $this->checkOwnership($ownershipEntity, $team, $this->_userId);
    }

    /**
     * Test DELETE /teams/{team_id}
     *
     * @use Env::isDev() to check whether the delete is authorized
     *
     * @test
     * @depends postTeam
     *
     * @param TeamsEntity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     *
     */
    public function deleteTeam(TeamsEntity $team): void
    {
        if (!Env::isDev()) {
            $this->markTestSkipped('Cannot delete teams by Env settings');
        }
        $response = $this->getHttp()->delete('/api/teams/' . $team->getId());
        $this->assertEquals(204, $response->getStatusCode());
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
     * @param $name
     * @return TeamsEntity
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    private function postOneTeam($name): TeamsEntity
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
            $team = new TeamsEntity($json);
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

    /**
     * @param TeamsEntity $team
     * @return OwnershipEntities
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\NotFound
     */
    private function getOwnership(TeamsEntity $team): OwnershipEntities
    {
        try {
            $response = $this->getHttp()->get(
                "/api/teams/{$team->getTeamId()}/ownership"
            );
        } catch (ClientException $e) {
            $this->fail("Cannot get the ownership of team #{$team->getTeamId()} :" . $e->getMessage());
        }

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        $this->assertIsArray($json, "Expected a list");


        $entities = new OwnershipEntities();
        foreach ($json as $entity) {
            try {
                $ownership = new OwnershipEntity($entity);
                var_dump($ownership->toArray());
                $entities->addEntity($ownership);
            } catch (\Exception $e) {
                $this->fail("Cannot add an ownership: " . $e->getMessage());
            }
        }
        return $entities;
    }

    /**
     * Check an ownership
     *
     * @param OwnershipEntity $ownership
     * @param TeamsEntity $team
     * @param int $user_id
     */
    private function checkOwnership(OwnershipEntity $ownership, TeamsEntity $team, $user_id)
    {
        $this->assertObjectHasAttribute('user_id', $ownership);
        $this->assertEquals($user_id, $ownership->getUserId(), 'user_id is not matching');

        $this->assertObjectHasAttribute('team_id', $ownership);
        $this->assertEquals($team->getId(), $ownership->getTeamId(), 'team_id is not matching');

        $this->assertObjectHasAttribute('resource', $ownership);
        $this->assertEquals(self::RESOURCE, $ownership->getResource(), 'resource is not matching');

        $this->assertObjectHasAttribute('organization_id', $ownership);
        $this->assertNull($ownership->getOrganizationId(), 'organization_id is expected to be null');
    }

}