<?php
/**
 * Class OrganizationTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Auth\Acl;
use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Exception\ClientException;
use Tests\Core\IntegrationTest;
use Organizations\Entity;

use Core\Env;

use Core\Exception\NotFound;
use Core\Exception\Runtime;
use \Core\Exception\Range;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class OrganizationTest
 *
 * @uses CheckPagesAreAccessibleTrait::checkPageIsAccessible()
 *
 * @package Tests\IntegrationTests
 */
class OrganizationTest extends IntegrationTest
{
    /** Generic methods for Teams */
    use OrganizationTrait;
    /** Generic Check Pages Are Accessible test */
    use CheckPagesAreAccessibleTrait;

    /** User Id to be used for the tests */
    protected ?int $userId = 1;

    /** @var string Team name for tests */
    private const ORGANIZATION_NAME = 'OrgUnitTest';

    /** @var int Another user, not the owner of the test organization */
    private const USER_2 = 2;

    /** @var array<array{0: string, 1: bool, 2?: bool}> Accessible Pages: read by CheckPagesAreAccessibleTrait (reflection) */
    protected const ACCESSIBLE_PAGES_PROVIDER = [
        ['/views/organizations', true],        // Protected page
        ['/views/organizations', false, true], // Should pass with current user_id

        ['/views/organizations/new', true],        // Protected page
        ['/views/organizations/new', false, true], // Should pass with current user_id
    ];

    /**
     * Test POST /organizations
     *
     * @return Entity
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    public function postOrganization(): Entity
    {
        return $this->postOneOrganization(self::getOrganizationName());
    }

    /**
     * Test GET /organizations: the owner gets the organization (s)he created
     *
     * @param Entity $organization
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postOrganization')]
    public function getOrganizations(Entity $organization): void
    {
        $organizationIds = $this->getOrganizationIds($this->getHttp()->get('/api/organizations'));
        $this->assertContains($organization->getId(), $organizationIds, 'Could not find the created organization');
    }

    /**
     * Test GET /organizations: a user without any ORGANIZATIONS role is not allowed
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postOrganization')]
    public function getOrganizationsWithoutRole(): void
    {
        $roles = (new \Roles\Mapper(Env::getDb()))->getByUserId(self::USER_2);
        if ($roles->has(Acl::ROLE_ORGANIZATIONS_OWNER) || $roles->has(Acl::ROLE_ORGANIZATIONS_ADMIN)) {
            $this->markTestSkipped('User #' . self::USER_2 . ' has an ORGANIZATIONS role');
        }

        $this->userId = self::USER_2;
        try {
            $this->getHttp()->get('/api/organizations');
            $this->fail('Expected a 403');
        } catch (ClientException $e) {
            $this->assertEquals(StatusCodeInterface::STATUS_FORBIDDEN, $e->getCode());
        }
    }

    /**
     * Test GET /organizations: only the organizations of the logged in user
     *
     * @param Entity $organization Created by user #1: user #2 is not the owner
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postOrganization')]
    public function getOrganizationsOfAnotherUser(Entity $organization): void
    {
        $this->userId = self::USER_2;
        $response = $this->withTemporaryRoles(
            self::USER_2,
            [Acl::ROLE_ORGANIZATIONS_OWNER],
            fn () => $this->getHttp()->get('/api/organizations')
        );

        $this->assertNotContains($organization->getId(), $this->getOrganizationIds($response), 'The organization of another user is returned');
    }

    /**
     * Test GET /organizations: ORGANIZATIONS.ADMIN gets all the organizations, not only the ones (s)he owns
     *
     * @param Entity $organization Created by user #1: user #2 is not the owner
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postOrganization')]
    public function getOrganizationsAsOrganizationsAdmin(Entity $organization): void
    {
        $this->userId = self::USER_2;
        $response = $this->withTemporaryRoles(
            self::USER_2,
            [Acl::ROLE_ORGANIZATIONS_ADMIN],
            fn () => $this->getHttp()->get('/api/organizations')
        );

        $this->assertContains($organization->getId(), $this->getOrganizationIds($response), 'ORGANIZATIONS.ADMIN should get the organizations (s)he does not own');
    }

    /**
     * A team of user #2 only: the team user #1 tries to attach to its organization (created by user #1, handed over)
     *
     * The test client sets its user at its first request: one user per test
     *
     * @return int Its ID
     */
    #[Test]
    public function postTeamOfUser2(): int
    {
        $json = ['headers' => ['Content-Type' => 'application/json']];
        $team = json_decode((string) $this->getHttp()->post('/api/teams', $json + ['json' => ['name' => self::ORGANIZATION_NAME]])->getBody(), true);
        $teamId = (int) $team['team_id'];

        $response = $this->getHttp()->post("/api/teams/$teamId/ownership", $json + [
            'json' => ['user_id' => self::USER_2, 'resource' => Acl::RESOURCE_TEAMS, 'team_id' => $teamId],
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
        $owners = json_decode((string) $this->getHttp()->get("/api/teams/$teamId/ownership")->getBody(), true);
        foreach ($owners as $owner) {
            if ($owner['user_id'] === $this->userId) {
                $response = $this->getHttp()->delete("/api/teams/$teamId/ownership/{$owner['ownership_id']}");
                $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
            }
        }

        return $teamId;
    }

    /**
     * Test POST /api/organizations with another user's team: refused, no organization created
     *
     * @param int $teamOfUser2
     */
    #[Test]
    #[Depends('postTeamOfUser2')]
    public function postOrganizationWithAnotherUsersTeam(int $teamOfUser2): void
    {
        $name = self::ORGANIZATION_NAME . ' (another\'s team)';
        $response = $this->getHttp()->post('/api/organizations', [
            'headers' => ['Content-Type' => 'application/json'],
            'http_errors' => false,
            'json' => ['name' => $name, 'teams' => [(string) $teamOfUser2]],
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_FORBIDDEN, $response->getStatusCode());

        $organizations = json_decode((string) $this->getHttp()->get('/api/organizations')->getBody(), true);
        $this->assertNotContains($name, array_column($organizations, 'name'), 'An organization created anyway');
    }

    /**
     * Test PUT /api/organizations/{id}: another user's team refused, nothing changed; its own team attached; no `teams`
     * (the form, all unchecked): its teams detached; no name: refused
     *
     * @param Entity $organization
     * @param int $teamOfUser2
     */
    #[Test]
    #[Depends('postOrganization')]
    #[Depends('postTeamOfUser2')]
    public function putOrganizationTeams(Entity $organization, int $teamOfUser2): void
    {
        $uri = '/api/organizations/' . $organization->getId();
        $put = fn (array $body) => $this->getHttp()->put($uri, [
            'headers' => ['Content-Type' => 'application/json'], 'http_errors' => false, 'json' => $body,
        ]);
        $teams = fn () => array_column(json_decode((string) $this->getHttp()->get("$uri/teams")->getBody(), true), 'team_id');

        //--- Another user's team
        $this->assertEquals(StatusCodeInterface::STATUS_FORBIDDEN, $put(['name' => self::ORGANIZATION_NAME, 'teams' => [(string) $teamOfUser2]])->getStatusCode());
        $this->assertNotContains($teamOfUser2, $teams());

        //--- Its own team, then none
        $team = json_decode((string) $this->getHttp()->post('/api/teams', [
            'headers' => ['Content-Type' => 'application/json'], 'json' => ['name' => self::ORGANIZATION_NAME],
        ])->getBody(), true);
        try {
            $this->assertEquals(StatusCodeInterface::STATUS_OK, $put(['name' => self::ORGANIZATION_NAME, 'teams' => [(string) $team['team_id']]])->getStatusCode());
            $this->assertSame([$team['team_id']], $teams());
            $this->assertEquals(StatusCodeInterface::STATUS_OK, $put(['name' => self::ORGANIZATION_NAME])->getStatusCode());
            $this->assertSame([], $teams());
        } finally {
            $this->getHttp()->delete("/api/teams/{$team['team_id']}", ['http_errors' => false]);
        }

        //--- No name
        $this->assertEquals(416, $put(['teams' => []])->getStatusCode());

        //--- The chart's file name: a PNG or an SVG
        $this->assertEquals(416, $put(['name' => self::ORGANIZATION_NAME, 'chart_filename' => '%%NAME%% Happiness.jpg'])->getStatusCode());
        $this->assertEquals(416, $put(['name' => self::ORGANIZATION_NAME, 'chart_filename' => 'Happiness'])->getStatusCode());
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $put(['name' => self::ORGANIZATION_NAME, 'chart_filename' => '%%NAME%% Happiness.svg'])->getStatusCode());
    }

    /**
     * OrganizationsTeams\Mapper::updateTeams(): a team not the user's, refused before any change (behind the
     * controller's own check)
     *
     * @param Entity $organization
     * @param int $teamOfUser2
     */
    #[Test]
    #[Depends('postOrganization')]
    #[Depends('postTeamOfUser2')]
    public function updateTeamsRefusesAnotherUsersTeam(Entity $organization, int $teamOfUser2): void
    {
        $db = Env::getDb();
        $userTeams = (new \Teams\Mapper($db))->getByUserId($this->userId);
        $mapper = new \OrganizationsTeams\Mapper($db);

        try {
            $mapper->updateTeams($organization, [$teamOfUser2], $userTeams);
            $this->fail('Another user\'s team attached');
        } catch (\Core\Exception\Forbidden $e) {
            $this->assertStringContainsString("#$teamOfUser2", $e->getMessage());
        }
        $this->assertNotContains($teamOfUser2, $mapper->getTeamsByOrganization($organization)->toArray('team_id'));
    }

    /**
     * User #2 hands its team back to user #1
     *
     * @param int $teamOfUser2
     * @return int
     */
    #[Test]
    #[Depends('postTeamOfUser2')]
    public function handBackTeamOfUser2(int $teamOfUser2): int
    {
        $this->userId = self::USER_2;
        $json = ['headers' => ['Content-Type' => 'application/json']];

        $owners = json_decode((string) $this->getHttp()->get("/api/teams/$teamOfUser2/ownership")->getBody(), true);
        $response = $this->getHttp()->post("/api/teams/$teamOfUser2/ownership", $json + [
            'json' => ['user_id' => 1, 'resource' => Acl::RESOURCE_TEAMS, 'team_id' => $teamOfUser2],
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
        $response = $this->getHttp()->delete("/api/teams/$teamOfUser2/ownership/{$owners[0]['ownership_id']}");
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());

        return $teamOfUser2;
    }

    /**
     * Delete user #2's former team, user #1's again
     *
     * @param int $teamOfUser2
     */
    #[Test]
    #[Depends('handBackTeamOfUser2')]
    public function deleteTeamOfUser2(int $teamOfUser2): void
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot delete teams by Env settings');
        }
        $response = $this->getHttp()->delete("/api/teams/$teamOfUser2");
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
    }

    /**
     * Test DELETE /teams/{team_id}
     *
     * @uses Env::isDev() to check whether the delete is authorized
     *
     * @param Entity $organization
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postOrganization')]
    public function deleteOrganization(Entity $organization): void
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot delete organizations by Env settings');
        }
        $response = $this->getHttp()->delete('/api/organizations/' . $organization->getId());
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
    }

    /**
     * Organization IDs of a GET /organizations response
     *
     * @param \Psr\Http\Message\ResponseInterface $response
     *
     * @return int[]
     */
    private function getOrganizationIds(\Psr\Http\Message\ResponseInterface $response): array
    {
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());

        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($json)) {
            $this->fail('Expected a valid JSON list');
        }

        return array_column($json, 'organization_id');
    }

    /**
     * Get the team test's name
     *
     * @return string
     */
    public static function getOrganizationName(): string
    {
        return self::ORGANIZATION_NAME;
    }
}