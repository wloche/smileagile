<?php
/**
 * Class TeamTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Exception\NotFound;
use Core\Exception\Runtime;
use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Exception\ClientException;
use Teams\Entity;
use \Core\Exception\Range;
use \Core\Env;
use Tests\Core\IntegrationTest;
use PHPUnit\Framework\Attributes\DataProvider;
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

    /** User Id to be used for the tests */
    protected ?int $userId = 1;

    /** @var string Team name for tests */
    private const TEAM_NAME = 'UnitTest';

    /** @var int Another user, not an owner of the test team */
    private const USER_2 = 2;

    /** @var array<array{0: string, 1: bool, 2?: bool}> Accessible Pages: read by CheckPagesAreAccessibleTrait (reflection) */
    protected const ACCESSIBLE_PAGES_PROVIDER = [
        ['/views/teams', true],            // Protected page
        ['/views/teams', false, true],     // Should pass with current user_id

        ['/views/teams/new', true],        // Protected page
        ['/views/teams/new', false, true], // Should pass with current user_id
    ];

    /**
     * The new team's form checked as typed and at its submission, not at load: its empty name not in error at once
     */
    #[Test]
    public function newTeamFormNotCheckedAtLoad(): void
    {
        $page = (string) $this->getHttp()->get('/views/teams/new')->getBody();
        $this->assertMatchesRegularExpression('#<form name="team" class="validation-form" data-validate="submit"#', $page);
    }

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
    public function postDupedTeam(Entity $team): Entity
    {
        return $this->postOneTeam(self::getTeamName());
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
    #[Depends('postDupedTeam')]
    public function deleteDupedTeam(Entity $team): void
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
    public function getTeams(Entity $team): void
    {
        $response = $this->getHttp()->get('/api/teams');

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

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
     * Test GET /teams: only the teams of the logged in user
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
        $this->userId = self::USER_2;

        $response = $this->getHttp()->get('/api/teams');

        //--- Basic
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());

        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($json)) {
            $this->fail('Expected a valid JSON list');
        }

        $teamIds = array_column($json, 'team_id');
        $this->assertNotContains($team->getTeamId(), $teamIds, 'The team of another user is returned');
    }

    /**
     * Test GET /teams: TEAMS.ADMIN gets all the teams, not only the ones (s)he owns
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
        $this->userId = self::USER_2;
        $response = $this->withTemporaryRoles(
            self::USER_2,
            [\Auth\Acl::ROLE_TEAMS_ADMIN],
            fn () => $this->getHttp()->get('/api/teams')
        );

        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());

        $json = @json_decode((string) $response->getBody(), true);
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
    public function getOneTeam(Entity $team): void
    {
        $response = $this->getHttp()->get('/api/teams/' . $team->getId());

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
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
     * Test PUT /api/teams/{team_id}: its name, survey pattern, chart's file name, survey wording; its picture kept
     * (its upload's), whatever the request sends
     *
     * @param Entity $team
     */
    #[Test]
    #[Depends('postTeam')]
    public function putTeam(Entity $team): void
    {
        $response = $this->getHttp()->put('/api/teams/' . $team->getId(), [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'name' => self::getTeamName(), 'survey_pattern' => '%%TEAM%% Sprint %%LAST+1%%',
                'chart_filename' => '%%TEAM%%.svg', 'survey_wording' => '2', 'picture_name' => 'another-team.jpg',
            ]
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(self::getTeamName(), $json['name']);
        $this->assertSame('%%TEAM%% Sprint %%LAST+1%%', $json['survey_pattern']);
        $this->assertSame('%%TEAM%%.svg', $json['chart_filename']);
        $this->assertSame(2, $json['survey_wording']);
        $this->assertNotEquals('another-team.jpg', $json['picture_name']);
    }

    /**
     * Teams without a name, or a name not a text, or too long: refused as invalid
     *
     * @return array
     */
    public static function invalidNamesProvider(): array
    {
        return [
            'no name'     => [[]],
            'an empty one' => [['name' => '  ']],
            'a list'      => [['name' => ['Phoenix']]],
            'too long'    => [['name' => str_repeat('a', Entity::NAME_MAX_LENGTH + 1)]],
        ];
    }

    /**
     * Test PUT /api/teams/{team_id}, without a valid name
     *
     * @param array  $body The request's body (from invalidNamesProvider())
     * @param Entity $team
     */
    #[Test]
    #[Depends('postTeam')]
    #[DataProvider('invalidNamesProvider')]
    public function putTeamWithoutName(array $body, Entity $team): void
    {
        try {
            $this->getHttp()->put('/api/teams/' . $team->getId(), [
                'headers' => ['Content-Type' => 'application/json'],
                'json' => $body
            ]);
            $this->fail('Expected GuzzleHttp\Exception\ClientException');
        } catch (ClientException $e) {
            $this->assertEquals(416, $e->getCode(), 'A Range should have been raised');
        }
    }

    /**
     * Test POST /api/teams, a name not a text
     */
    #[Test]
    public function postTeamNameNotAText(): void
    {
        try {
            $this->getHttp()->post('/api/teams', [
                'headers' => ['Content-Type' => 'application/json'],
                'json' => ['name' => ['Phoenix']]
            ]);
            $this->fail('Expected GuzzleHttp\Exception\ClientException');
        } catch (ClientException $e) {
            $this->assertEquals(416, $e->getCode(), 'A Range should have been raised');
        }
    }

    /**
     * Test POST /api/teams: its ID, UUID and picture the app's, not the request's (a picture's name set at the
     * creation was deleted at the next upload: another team's)
     */
    #[Test]
    public function postTeamOnlyItsFields(): void
    {
        $sent = ['team_id' => 999999, 'uuid' => str_repeat('a', 36), 'picture_name' => 'another-team.jpg'];
        $response = $this->getHttp()->post('/api/teams', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => ['name' => self::getTeamName() . ' (fields)'] + $sent
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

        try {
            $this->assertNotEquals($sent['team_id'], $json['team_id']);
            $this->assertNotEquals($sent['uuid'], $json['uuid']);
            $this->assertNotEquals($sent['picture_name'], $json['picture_name']);
        } finally {
            //--- Deleted even on a failure
            $response = $this->getHttp()->delete('/api/teams/' . $json['team_id']);
            $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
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
     * Test DELETE /teams/{team_id} (again, expect a 404)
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
    public function reDeleteTeam(Entity $team): void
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