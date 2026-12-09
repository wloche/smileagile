<?php
/**
 * Class TeamTokenTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Exception\NotFound;
use Core\Exception\Runtime;
use Fig\Http\Message\StatusCodeInterface;
use Teams\Entity;
use Tokens\Entity as TokensEntity;
use Core\Exception\Range;
use Core\Env;
use Tests\Core\IntegrationTest;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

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

    /** User Id to be used for the tests */
    protected ?int $userId = 1;

    /** @var string Team name for tests */
    private const TEAM_NAME = 'UnitTest-Token';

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
     * Test that the team chart is protected
     *
     * @param Entity $team
     *
     * @return void
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('postTeam')]
    public function checkProtectedPath(Entity $team): void
    {
        $this->unsetUserId();

        $response = $this->getHttp()->get("/views/teams/{$team->getId()}/chart?filename=morale.png");
        $this->assertEquals(StatusCodeInterface::STATUS_FOUND, $response->getStatusCode());
        $this->assertEquals('/views/users/auth?back_uri=' . urlencode("/views/teams/{$team->getId()}/chart"), $response->getHeaderLine('Location'));

        $this->resetUserId();
    }

    /**
     * Test POST /teams/token
     *
     * @param Entity $team
     * @return TokensEntity
     */
    #[Test]
    #[Depends('postTeam')]
    public function postTeamToken(Entity $team): TokensEntity
    {
        return $this->createToken($team);
    }

    /**
     * Test DELETE /teams/{team_id}
     *
     * @uses Env::isDev() to check whether the delete is authorized
     *
     * @param Entity $team
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('postTeamToken')]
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
     * @param Entity       $team
     * @param TokensEntity $token
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('postTeamToken')]
    public function getTeamToken(Entity $team, TokensEntity $token): void
    {
        $this->getToken($team);
    }

    /**
     * Test POST /teams/token again: its team has one already, refused (422, an error 500 before), the link unchanged
     *
     * @param Entity       $team
     * @param TokensEntity $token
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('postTeamToken')]
    public function rePostTeamToken(Entity $team, TokensEntity $token): void
    {
        $response = $this->getHttp()->post("/api/teams/{$team->getId()}/token", ['http_errors' => false]);
        $this->assertEquals(StatusCodeInterface::STATUS_UNPROCESSABLE_ENTITY, $response->getStatusCode());

        $stored = json_decode((string) $this->getHttp()->get("/api/teams/{$team->getId()}/token")->getBody(), true);
        $this->assertSame($token->getJwt(), $stored['jwt']);
    }

    /**
     * Test that the team chart is protected by a token
     *
     * @param Entity       $team
     * @param TokensEntity $token
     *
     * @return void
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('postTeamToken')]
    public function checkJwtPath(Entity $team, TokensEntity $token): void
    {
        $this->unsetUserId();

        $response = $this->getHttp()->get("/views/teams/{$team->getId()}/chart/token/{$token->getJwt()}?filename=morale.png");
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());

        $this->assertEquals('image/png', $response->getHeaderLine('Content-Type'));
        $this->assertEquals('inline; filename="morale.png"', $response->getHeaderLine('Content-Disposition'));
        $this->assertEquals('no-cache', $response->getHeaderLine('Cache-Control'), 'Checked again on each view: a revoked link stops at once');

        $this->resetUserId();
    }

    /**
     * The public chart's file name, cleaned: a quote adds no parameter to the header
     *
     * @param Entity       $team
     * @param TokensEntity $token
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('postTeamToken')]
    public function checkJwtPathFilenameCleaned(Entity $team, TokensEntity $token): void
    {
        $this->unsetUserId();

        $response = $this->getHttp()->get("/views/teams/{$team->getId()}/chart/token/{$token->getJwt()}?filename=" . rawurlencode('a";x=y.png'));
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());
        $this->assertEquals('inline; filename="axy.png"', $response->getHeaderLine('Content-Disposition'));

        $this->resetUserId();
    }

    /**
     * The public chart: its number of sprints capped (Charts\ViewsController::MAX_SPRINTS), a huge one drawn as the most
     *
     * @param Entity       $team
     * @param TokensEntity $token
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('postTeamToken')]
    public function checkJwtPathSprintsCapped(Entity $team, TokensEntity $token): void
    {
        $this->unsetUserId();

        $response = $this->getHttp()->get(
            "/views/teams/{$team->getId()}/chart/token/{$token->getJwt()}?nb_sprints=100000000",
            ['http_errors' => false]
        );
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());
        $this->assertEquals('image/png', $response->getHeaderLine('Content-Type'));

        $this->resetUserId();
    }

    /**
     * Test an invalid token raises a 403
     *
     * @anonymous To user unsetUserId() and resetUserId()
     *
     * @param Entity       $team
     * @param TokensEntity $token
     *
     * @return void
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('postTeamToken')]
    public function checkWrongJwtPath(Entity $team, TokensEntity $token): void
    {
        $this->unsetUserId();

        try {
            $response = $this->getHttp()->get("/views/teams/{$team->getId()}/chart/token/BAD{$token->getJwt()}?filename=morale.png");
            $this->fail("The chart is not supposed to be accesiible with an invalid token");
        } catch (\GuzzleHttp\Exception\ClientException $e) {
            $this->assertEquals(StatusCodeInterface::STATUS_FORBIDDEN, $e->getCode());
        }

        $this->resetUserId();
    }

    /**
     * Test DELETE /teams/token
     *
     * @param Entity $team
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('postTeamToken')]
    public function revokeTeamToken(Entity $team, TokensEntity $token): void
    {
        $this->deleteToken($team);
    }

    /**
     * A revoked link no longer opens the chart
     *
     * @param Entity       $team
     * @param TokensEntity $token The revoked one
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('postTeamToken')]
    public function revokedLinkIsForbidden(Entity $team, TokensEntity $token): void
    {
        $this->assertEquals(StatusCodeInterface::STATUS_FORBIDDEN, $this->getChartStatus($team, $token->getJwt()));
    }

    /**
     * After a revoke and a new link, only the new one opens the chart
     *
     * @param Entity       $team
     * @param TokensEntity $old The revoked one
     */
    #[Test]
    #[Depends('postTeam')]
    #[Depends('postTeamToken')]
    public function replacedLinkIsForbidden(Entity $team, TokensEntity $old): void
    {
        $new = $this->createToken($team);

        try {
            $this->assertNotEquals($old->getJwt(), $new->getJwt());
            $this->assertEquals(StatusCodeInterface::STATUS_FORBIDDEN, $this->getChartStatus($team, $old->getJwt()), 'The old link');
            $this->assertEquals(StatusCodeInterface::STATUS_OK, $this->getChartStatus($team, $new->getJwt()), 'The new link');
        } finally {
            //--- The team can't be deleted with a token
            $this->deleteToken($team);
        }
    }

    /**
     * Test DELETE /teams/{team_id}
     *
     * @uses Env::isDev() to check whether the delete is authorized
     *
     * @param Entity $team
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postTeam')]
    public function deleteTeam(Entity $team): void
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot delete teams by Env settings');
        }

        $response = $this->getHttp()->delete('/api/teams/' . $team->getId());
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
    }

    /**
     * Open the public chart link, without being logged in
     *
     * @param Entity $team
     * @param string $jwt
     *
     * @return int HTTP status
     */
    private function getChartStatus(Entity $team, string $jwt): int
    {
        $this->unsetUserId();

        try {
            return $this->getHttp()->get("/views/teams/{$team->getId()}/chart/token/$jwt", ['http_errors' => false])->getStatusCode();
        } finally {
            $this->resetUserId();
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