<?php
/**
 * Class TeamOwnershipTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Auth\Acl;
use Core\Exception\Runtime;
use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Exception\ClientException;

use Teams\Entity as TeamsEntity;
use Ownership\Entity as OwnershipEntity;
use Ownership\Entities as OwnershipEntities;
use \Core\Exception\Range;
use \Core\Env;

use Tests\Core\IntegrationTest;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class TeamOwnershipTest
 *
 * @package Tests\IntegrationTests
 */
class TeamOwnershipTest extends IntegrationTest
{
    /** Generic methods for Teams */
    use TeamTrait;

    private const RESOURCE = Acl::RESOURCE_TEAMS;

    /** @var int User Id to be used for the tests */
    protected $_userId = 1;

    /** @var string Team name for tests */
    private const TEAM_NAME = 'UnitTest';

    /** @var int User #2 for the tests */
    private const USER_2 = 2;

    /**
     * Test POST /teams
     *
     * @return TeamsEntity
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    public function postTeam(): TeamsEntity
    {
        return $this->postOneTeam(self::getTeamName());
    }

    /**
     * Check only the initial owner
     *
     * @param TeamsEntity $team
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\NotFound
     */
    #[Test]
    #[Depends('postTeam')]
    public function getOwnership1(TeamsEntity $team)
    {
        $ownershipEntities = $this->getOwnership($team);
        $this->assertCount(1, $ownershipEntities, "Expected only 1 ownership");

        /** @var $ownershipEntity OwnershipEntity */
        $ownershipEntity = $ownershipEntities->current();
        $this->checkOwnership($ownershipEntity, $team, $this->_userId);
        $this->assertFalse((bool) $ownershipEntity->getIsFavorite(), 'Team should be tagged as favorite');
    }

    /**
     * Test POST /api/teams/{team_id}/ownership
     *
     * @param TeamsEntity $team
     * @return OwnershipEntity
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\NotFound
     */
    #[Test]
    #[Depends('postTeam')]
    public function addOwnership(TeamsEntity $team): OwnershipEntity
    {
        try {
            $response = $this->getHttp()->post(
                "/api/teams/{$team->getTeamId()}/ownership",
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => [
                        'user_id'         => self::USER_2,
                        'resource'        => self::RESOURCE,
                        'team_id'         => $team->getId(),
                        'organization_id' => null,
                        'is_favorite'     => 1
                    ]
                ]
            );
        } catch (ClientException $e) {
            $this->fail('Cannot create a ownership: ' . $e->getMessage());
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
            $ownership = new OwnershipEntity($json);
        } catch (Range $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
            $ownership = null;
        } catch (Runtime $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
            $ownership = null;
        }

        $this->checkOwnership($ownership, $team, self::USER_2);
        $this->assertTrue((bool) $ownership->getIsFavorite(), 'Team should be tagged as favorite');
        return $ownership;
    }

    /**
     * Unset owner #2 (using User #1 => should fail)
     *
     * @param TeamsEntity $team
     * @param OwnershipEntity $ownership
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\NotFound
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('addOwnership')]
    public function unsetOwnershipFavoriteWrongOwner(TeamsEntity $team, OwnershipEntity $ownership)
    {
        try {
            $response = $this->getHttp()->patch(
                "/api/teams/{$team->getTeamId()}/ownership/{$ownership->getOwnershipId()}",
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => [
                        [ 'op' => 'replace', 'path' => '/is_favorite', 'value' => 0 ]
                    ]
                ]
            );
            $this->fail('User #1 is not supposed to be able to patch a ownership for user 2');
        } catch (ClientException $e) {
            //--- Expected to fail :)
            $this->assertEquals(403, $e->getCode());
        }
    }

    /**
     * Unset owner #2 (using User #2 => should pass)
     *
     * @param TeamsEntity $team
     * @param OwnershipEntity $ownership
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\NotFound
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('addOwnership')]
    public function unsetOwnershipFavorite(TeamsEntity $team, OwnershipEntity $ownership)
    {

        $userId = $this->_userId;
        $this->_userId = self::USER_2;

        try {
            $response = $this->getHttp()->patch(
                "/api/teams/{$team->getTeamId()}/ownership/{$ownership->getOwnershipId()}",
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => [
                        [ 'op' => 'replace', 'path' => '/is_favorite', 'value' => 0 ]
                    ]
                ]
            );
        } catch (ClientException $e) {
            $this->fail('Cannot patch a ownership: ' . $e->getMessage());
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
            $ownership = new OwnershipEntity($json);
        } catch (Range $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
            $ownership = null;
        } catch (Runtime $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
            $ownership = null;
        }

        $this->checkOwnership($ownership, $team, self::USER_2);
        $this->assertFalse((bool) $ownership->getIsFavorite(), 'Team should be tagged as favorite');

        $this->_userId = $userId;
    }

    /**
     * Check there are 2 owners
     *
     * @param TeamsEntity $team
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\NotFound
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('addOwnership')]
    public function getOwnership2(TeamsEntity $team)
    {
        $ownershipEntities = $this->getOwnership($team);
        $this->assertCount(2, $ownershipEntities, "Expected only 1 ownership");

        $this->checkOwnership($ownershipEntities->current(), $team, $this->_userId);
        $ownershipEntities->next();
        $this->checkOwnership($ownershipEntities->current(), $team, self::USER_2);
    }

    /**
     * Test GET /api/teams/{$team->getTeamId()}/ownership/{ownership_id}
     *
     * @param TeamsEntity $team
     * @param OwnershipEntity $ownership
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\NotFound
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('addOwnership')]
    public function checkOneOwnership(TeamsEntity $team, OwnershipEntity $ownership)
    {
        try {
            $response = $this->getHttp()->get(
                "/api/teams/{$team->getTeamId()}/ownership/{$ownership->getOwnershipId()}"
            );
        } catch (ClientException $e) {
            $this->fail('Cannot get an ownership: ' . $e->getMessage());
        }

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'A response body is expected');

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

        $this->checkOwnership($ownership, $team, self::USER_2);
    }


    /**
     * Test GET /api/teams/{$team->getTeamId()}/ownership/{ownership_id}, negative ownership_id
     *
     * @param TeamsEntity $team
     * @param OwnershipEntity $ownership
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\NotFound
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('addOwnership')]
    public function checkInvalidOwnership(TeamsEntity $team, OwnershipEntity $ownership)
    {
        try {
            $response = $this->getHttp()->get(
                "/api/teams/{$team->getTeamId()}/ownership/-50"
            );
            $this->fail('416 exception expected');
        } catch (ClientException $e) {
            $this->assertEquals(416, $e->getCode(), '416 exception expected');
        }
    }

    /**
     * Test DELETE /api/teams/{team_id}/ownership
     *
     * @param TeamsEntity $team
     * @param OwnershipEntity $ownership
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\NotFound
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('addOwnership')]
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
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
        $this->assertEmpty((string) $response->getBody(), 'A response body is not expected');
    }

    /**
     * Check only the initial owner is alone again
     *
     * @param TeamsEntity $team
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\NotFound
     */
    #[Test]
    #[Depends('postTeam')]
    public function getOwnership3(TeamsEntity $team)
    {
        $ownershipEntities = $this->getOwnership($team);

        $this->assertCount(1, $ownershipEntities, "Expected only 1 ownership");

        /** @var $ownershipEntity OwnershipEntity */
        $ownershipEntity = $ownershipEntities->current();
        $this->checkOwnership($ownershipEntity, $team, $this->_userId);
    }

    /**
     * A second team, of user #2 (and user #1: user #2's daily limit of new teams left alone): the path of user #2's
     * attempts on the first team's ownership
     *
     * The test client sets its user at its first request: one user per test
     *
     * @return TeamsEntity
     */
    #[Test]
    public function postTeam2(): TeamsEntity
    {
        $team2 = $this->postOneTeam(self::getTeamName());
        $response = $this->getHttp()->post("/api/teams/{$team2->getId()}/ownership", [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => ['user_id' => self::USER_2, 'resource' => self::RESOURCE, 'team_id' => $team2->getId()],
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());

        return $team2;
    }

    /**
     * The first team's ownership, user #1's (its only one)
     *
     * @param TeamsEntity $team
     * @return int Its ID
     */
    #[Test]
    #[Depends('postTeam')]
    public function ownershipOfTeam1(TeamsEntity $team): int
    {
        return (int) $this->getOwnership($team)->current()->getOwnershipId();
    }

    /**
     * Another team's ownership, through the user's own team (the ACL checks the path's team): not found; another
     * team's ownership in a PUT of one's own: refused, nothing changed
     *
     * @param TeamsEntity $team        User #1's only
     * @param TeamsEntity $team2       User #2's (and user #1's)
     * @param int         $ownershipId User #1's ownership of the first team
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('postTeam2')]
    #[Depends('ownershipOfTeam1')]
    public function otherTeamOwnershipNotReachable(TeamsEntity $team, TeamsEntity $team2, int $ownershipId): void
    {
        $this->_userId = self::USER_2;

        $uri = "/api/teams/{$team2->getId()}/ownership/$ownershipId";
        $patch = [['op' => 'replace', 'path' => '/is_favorite', 'value' => 1]];
        foreach (['GET' => null, 'PATCH' => $patch, 'DELETE' => null] as $method => $json) {
            $options = ['headers' => ['Content-Type' => 'application/json'], 'http_errors' => false];
            if ($json !== null) {
                $options['json'] = $json;
            }
            $this->assertEquals(404, $this->getHttp()->request($method, $uri, $options)->getStatusCode(), "$method $uri");
        }

        //--- Granting oneself the first team, through one's own
        $response = $this->getHttp()->put("/api/teams/{$team2->getId()}/ownership", [
            'headers' => ['Content-Type' => 'application/json'],
            'http_errors' => false,
            'json' => [['user_id' => self::USER_2, 'resource' => self::RESOURCE, 'team_id' => $team->getId()]],
        ]);
        $this->assertEquals(409, $response->getStatusCode(), 'PUT an ownership of another team');

        //--- One's own team's owners untouched
        $owners = $this->getOwnership($team2)->getUserIds(self::RESOURCE);
        sort($owners);
        $this->assertSame([1, self::USER_2], $owners);
    }

    /**
     * The first team's owners untouched by user #2's attempts
     *
     * @param TeamsEntity $team
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('otherTeamOwnershipNotReachable')]
    public function team1OwnersUntouched(TeamsEntity $team): void
    {
        $this->assertSame([$this->_userId], $this->getOwnership($team)->getUserIds(self::RESOURCE));
    }

    /**
     * Delete the second team: user #2's ownership, then the team
     *
     * @param TeamsEntity $team2
     */
    #[Test]
    #[Depends('postTeam2')]
    public function deleteTeam2(TeamsEntity $team2): void
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot delete teams by Env settings');
        }
        foreach ($this->getOwnership($team2) as $ownership) {
            if ($ownership->getUserId() === self::USER_2) {
                $response = $this->getHttp()->delete("/api/teams/{$team2->getId()}/ownership/{$ownership->getOwnershipId()}");
                $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
            }
        }
        $response = $this->getHttp()->delete('/api/teams/' . $team2->getId());
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
    }

    /**
     * Test DELETE /teams/{team_id}
     *
     * @use Env::isDev() to check whether the delete is authorized
     *
     * @param TeamsEntity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('postTeam')]
    public function deleteTeam(TeamsEntity $team): void
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot delete teams by Env settings');
        }
        $response = $this->getHttp()->delete('/api/teams/' . $team->getId());
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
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
     * Test GET /api/teams/{$team->getTeamId()}/ownership
     *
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
        $this->assertObjectHasProperty('user_id', $ownership);
        $this->assertEquals($user_id, $ownership->getUserId(), 'user_id is not matching');

        $this->assertObjectHasProperty('team_id', $ownership);
        $this->assertEquals($team->getId(), $ownership->getTeamId(), 'team_id is not matching');

        $this->assertObjectHasProperty('resource', $ownership);
        $this->assertEquals(self::RESOURCE, $ownership->getResource(), 'resource is not matching');

        $this->assertObjectHasProperty('organization_id', $ownership);
        $this->assertNull($ownership->getOrganizationId(), 'organization_id is expected to be null');
    }

}