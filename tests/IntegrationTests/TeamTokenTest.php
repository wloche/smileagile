<?php
/**
 * Class TeamTokenTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Core\Exception\NotFound;
use Core\Exception\Runtime;
use Fig\Http\Message\StatusCodeInterface;
use Teams\Entity;
use Tokens\Entity as TokensEntity;
use \Core\Exception\Range;
use \Core\Env;
use Tests\Core\IntegrationTest;

/**
 * Class TeamTokenTest
 *
 * @uses CheckPagesAreAccessibleTrait::checkPageIsAccessible()
 *
 * @package Tests\IntegrationTests
 */
class TeamTokenTest extends IntegrationTest
{
    /** Generic methods for Teams */
    use TeamTrait;
    /** Generic methods for Tokens */
    use TokenTrait;
    /** Generic Check Pages Are Accessible test */
//    use CheckPagesAreAccessibleTrait;

    /** @var int User Id to be used for the tests */
    protected $_userId = 1;

    /** @var string Team name for tests */
    private const TEAM_NAME = 'UnitTest-Token';

    /** @var \string[][] Accessible Pages */
//    private const ACCESSIBLE_PAGES_PROVIDER = [
//        ['/views/teams', true],            // Protected page
//        ['/views/teams', false, true],     // Should pass with current user_id
//
//        ['/views/teams/new', true],        // Protected page
//        ['/views/teams/new', false, true], // Should pass with current user_id
//    ];

    /**
     * Test POST /teams
     *
     * @test
     *
     * @return Entity
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function postTeam(): Entity
    {
        return $this->postOneTeam(self::getTeamName());
    }



    /**
     * Test POST /teams/token
     *
     * @test
     * @depends postTeam
     *
     * @param Entity $team
     * @return TokensEntity
     */
    public function postTeamToken(Entity $team): TokensEntity
    {
        return $this->createToken($team);
    }

    /**
     * Test DELETE /teams/{team_id}
     *
     * @use Env::isDev() to check whether the delete is authorized
     *
     * @test
     * @depends postTeam
     * @depends postTeamToken
     *
     * @param Entity $team
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function deleteTeamFail(Entity $team, TokensEntity $token): void
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot delete teams by Env settings');
        }
        try {
            $response = $this->getHttp()->delete('/api/teams/' . $team->getId());
        } catch (\GuzzleHttp\Exception\ServerException $e) {
            $this->assertEquals(StatusCodeInterface::STATUS_INTERNAL_SERVER_ERROR, $e->getCode());
            $this->assertStringContainsString('Database error', $e->getMessage());
            return;
        }

        $this->fail('A token should be attached to the team and prevent its deletion');
    }

    /**
     * Test GET /teams/token
     *
     * @test
     * @depends postTeam
     * @depends postTeamToken
     *
     * @param Entity $team
     */
    public function getTeamToken(Entity $team, TokensEntity $token): void
    {
        $this->getToken($team);
    }

    /**
     * Test DELETE /teams/token
     *
     * @test
     * @depends postTeam
     * @depends postTeamToken
     *
     * @param Entity $team
     */
    public function revokeTeamToken(Entity $team, TokensEntity $token): void
    {
        $this->deleteToken($team);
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
     * @throws NotFound
     * @throws Runtime
     */
    public function deleteTeam(Entity $team): void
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

}