<?php
/**
 * Class TeamTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Core\Exception\NotFound;
use Core\Exception\Runtime;
use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Exception\ClientException;
use Teams\Entity;
use \Core\Exception\Range;
use \Core\Env;
use Tests\Core\IntegrationTest;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class TeamTest
 *
 * @uses CheckPagesAreAccessibleTrait::checkPageIsAccessible()
 *
 * @package Tests\IntegrationTests
 */
class TeamTest extends IntegrationTest
{
    /** Generic methods for Teams */
    use TeamTrait;
    /** Generic Check Pages Are Accessible test */
    use CheckPagesAreAccessibleTrait;

    /** @var int User Id to be used for the tests */
    protected $_userId = 1;

    /** @var string Team name for tests */
    private const TEAM_NAME = 'UnitTest';

    /** @var int Another user, not an owner of the test team */
    private const USER_2 = 2;

    /** @var \string[][] Accessible Pages */
    private const ACCESSIBLE_PAGES_PROVIDER = [
        ['/views/teams', true],            // Protected page
        ['/views/teams', false, true],     // Should pass with current user_id

        ['/views/teams/new', true],        // Protected page
        ['/views/teams/new', false, true], // Should pass with current user_id
    ];

    /**
     * Test POST /teams
     *
     * @return Entity
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    public function postTeam(): Entity
    {
        return $this->postOneTeam(self::getTeamName());
    }

    /**
     * Test POST /teams (again, expected to work just fine!!)
     *
     * @param Entity $team
     * @return Entity
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postTeam')]
    public function postDupedTeam($team): Entity
    {
        return $this->postOneTeam(self::getTeamName());
    }

    /**
     * Test DELETE /teams/{team_id}
     *
     * @use Env::isDev() to check whether the delete is authorized
     *
     * @param Entity $team
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postDupedTeam')]
    public function deleteDupedTeam($team): void
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot delete teams by Env settings');
        }
        $response = $this->getHttp()->delete('/api/teams/' . $team->getId());
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
    }

    /**
     * Test GET /teams
     *
     * @param Entity $team
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postTeam')]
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
     * Test GET /teams: only the teams of the logged in user (#929)
     *
     * @param Entity $team Created by user #1: user #2 is not an owner
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('postTeam')]
    public function getTeamsOfAnotherUser(Entity $team): void
    {
        $this->_userId = self::USER_2;

        $response = $this->getHttp()->get('/api/teams');

        //--- Basic
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());

        //--- Check the body is valid
        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($json)) {
            $this->fail('Expected a valid JSON list');
        }

        $teamIds = array_column($json, 'team_id');
        $this->assertNotContains($team->getTeamId(), $teamIds, 'The team of another user is returned');
    }

    /**
     * Test GET /teams: TEAMS.ADMIN gets all the teams, not only the ones (s)he owns (#929)
     *
     * The role is given to user #2 for this test only, and always removed.
     *
     * @param Entity $team Created by user #1: user #2 is not an owner
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('postTeam')]
    public function getTeamsAsTeamsAdmin(Entity $team): void
    {
        $this->_userId = self::USER_2;
        $response = $this->withTemporaryRoles(
            self::USER_2,
            [\Auth\Acl::ROLE_TEAMS_ADMIN],
            fn () => $this->getHttp()->get('/api/teams')
        );

        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());

        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($json)) {
            $this->fail('Expected a valid JSON list');
        }

        $teamIds = array_column($json, 'team_id');
        $this->assertContains($team->getTeamId(), $teamIds, 'TEAMS.ADMIN should get the teams (s)he does not own');
    }

    /**
     * Test GET /teams/{team_id}
     *
     * @param Entity $team
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postTeam')]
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
     * @param Entity $team
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postTeam')]
    public function deleteTeam($team): void
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot delete teams by Env settings');
        }
        $response = $this->getHttp()->delete('/api/teams/' . $team->getId());
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
    }

    /**
     * Test DELETE /teams/{team_id} (again, expect a 404)
     *
     * @use Env::isDev() to check whether the delete is authorized
     *
     * @param Entity $team
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postTeam')]
    public function reDeleteTeam($team): void
    {
        if (Env::isProd()) {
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

}