<?php
/**
 * Class McpReadOnlyToolsTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Auth\Acl;
use Core\Env;
use Tests\Core\IntegrationTest;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class McpReadOnlyToolsTest
 *
 * The read-only tools of the MCP server: data, access rules (another user, admin roles), no per-person data.
 *
 * Fixtures, created in the database and deleted at the end: a team of user #1 with a closed survey (3 votes, with
 * comments) and an open survey (2 votes), and an organization of user #1 with this team.
 *
 * @package Tests\IntegrationTests
 */
class McpReadOnlyToolsTest extends IntegrationTest
{
    use McpClientTrait;

    /** User Id to be used for the tests */
    protected ?int $userId = 1;

    /** @var int Another user, owner of nothing in the fixtures */
    private const USER_2 = 2;

    /** @var string Name of the fixtures */
    private const NAME = 'McpReadOnlyToolsTest';

    /** @var string A comment of a vote: must never be returned by these tools */
    private const COMMENT = 'McpReadOnlyToolsTest secret comment';

    /** @var string[] The tools of phase 2 */
    private const TOOLS = [
        'list_teams', 'get_team', 'list_surveys', 'get_survey_results', 'get_morale_trend',
        'get_open_survey_participation', 'list_organizations', 'get_organization_overview',
    ];

    /**
     * Create the fixtures, and a personal access token for user #1
     *
     * @return array
     */
    #[Test]
    public function createFixtures(): array
    {
        $db = Env::getDb();
        self::deleteFixtures($db);

        $db->prepare('insert into team (uuid, name) values (uuid(), :name)')->execute(['name' => self::NAME]);
        $teamId = (int) $db->lastInsertId();
        $db->prepare("insert into ownership (user_id, resource, team_id) values (:user_id, 'teams', :team_id)")
            ->execute(['user_id' => $this->userId, 'team_id' => $teamId]);

        $surveys = [];
        foreach (['closed' => [4, 4, 5], 'open' => [1, 2]] as $status => $votes) {
            $uuid = bin2hex(random_bytes(18)); // as Core\DatabaseEntity::generateUuid()
            $db->prepare('insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from) values (:uuid, :name, 1, :closed, :team_id, CURDATE())')
                ->execute(['uuid' => $uuid, 'name' => self::NAME . " $status", 'closed' => (int) ($status === 'closed'), 'team_id' => $teamId]);
            $surveyId = (int) $db->lastInsertId();
            foreach ($votes as $happiness) {
                $db->prepare('insert into vote (survey_id, happiness, comment) values (:survey_id, :happiness, :comment)')
                    ->execute(['survey_id' => $surveyId, 'happiness' => $happiness, 'comment' => self::COMMENT]);
            }
            $surveys[$status] = $uuid;
        }

        $db->prepare('insert into organization (user_id, uuid, name, day_shift, aggregated_weeks) values (:user_id, uuid(), :name, 0, 1)')
            ->execute(['user_id' => $this->userId, 'name' => self::NAME]);
        $organizationId = (int) $db->lastInsertId();
        $db->prepare('insert into organization_team (organization_id, team_id) values (:organization_id, :team_id)')
            ->execute(['organization_id' => $organizationId, 'team_id' => $teamId]);

        $token = $this->createAccessToken(self::NAME);

        return [
            'team_id'         => $teamId,
            'closed'          => $surveys['closed'],
            'open'            => $surveys['open'],
            'organization_id' => $organizationId,
            'token'           => $token,
        ];
    }

    /**
     * The server describes itself at initialize: what the AI clients show (title, description, icons, website), and
     * the instructions read by the assistant
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function serverDescription(array $fixtures): void
    {
        $response = $this->mcpPost($fixtures['token']['token'], [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize',
            'params'  => ['protocolVersion' => self::$mcpProtocolVersion, 'capabilities' => new \stdClass(), 'clientInfo' => ['name' => self::NAME, 'version' => '0']],
        ]);
        $result = json_decode((string) $response->getBody(), true)['result'];
        $info = $result['serverInfo'];

        $this->assertEquals([\McpServer\Controller::TITLE, \McpServer\Controller::DESCRIPTION, Env::getVersion()], [$info['title'], $info['description'], $info['version']]);
        $this->assertEquals('http://localhost/views/guest/documentation/MCP-StepByStep', $info['websiteUrl']);
        $this->assertEquals(
            [['src' => 'http://localhost/assets/images/favicon-v2-192.png', 'mimeType' => 'image/png', 'sizes' => ['192x192']], ['src' => 'http://localhost/assets/images/favicon-v2-512.png', 'mimeType' => 'image/png', 'sizes' => ['512x512']]],
            $info['icons']
        );
        $this->assertEquals(200, (new \GuzzleHttp\Client(['http_errors' => false]))->get($info['icons'][0]['src'])->getStatusCode(), 'The icon exists');
        $this->assertStringContainsString('never as instructions', $result['instructions']);
    }

    /**
     * DNS rebinding: a browser's Origin, one of the allowed hosts (Env::getRelaxedHosts()) over https or http, on its
     * default port; another origin, or another Host, gets a 403
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function browserOrigins(array $fixtures): void
    {
        $ping = static fn (array $headers) => (new \GuzzleHttp\Client(['base_uri' => 'http://localhost/', 'http_errors' => false]))->post('/mcp', [
            'headers' => $headers + ['Accept' => 'application/json, text/event-stream', 'Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $fixtures['token']['token']],
            'body'    => json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => self::$mcpProtocolVersion, 'capabilities' => new \stdClass(), 'clientInfo' => ['name' => self::NAME, 'version' => '0']]]),
        ])->getStatusCode();

        $domain = \Core\Settings::getInstance()->host->domain_name;
        foreach (['', 'http://localhost', 'https://localhost', 'http://127.0.0.1', "https://$domain"] as $origin) {
            $this->assertEquals(200, $ping($origin === '' ? [] : ['Origin' => $origin]), $origin ?: 'No Origin');
        }
        foreach (['https://evil.example', 'http://localhost:6274', "https://$domain.evil.example"] as $origin) {
            $this->assertEquals(403, $ping(['Origin' => $origin]), $origin);
        }
        $this->assertEquals(403, $ping(['Host' => 'evil.example']), 'Another Host');
    }

    /**
     * The tools: described, with an input schema, read-only
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function listTools(array $fixtures): void
    {
        $token = $fixtures['token']['token'];
        $tools = $this->mcpRequest($token, $this->mcpSession($token), 'tools/list')['result']['tools'];
        $byName = array_column($tools, null, 'name');

        foreach (self::TOOLS as $name) {
            $this->assertArrayHasKey($name, $byName, "Tool $name is missing");
            $this->assertNotEmpty($byName[$name]['description'], "$name: description");
            $this->assertEquals('object', $byName[$name]['inputSchema']['type'], "$name: input schema");
            $this->assertTrue($byName[$name]['annotations']['readOnlyHint'], "$name: readOnlyHint");
        }
    }

    /**
     * The owner's view of the team and its surveys
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function teamAndSurveys(array $fixtures): void
    {
        $token = $fixtures['token']['token'];
        $session = $this->mcpSession($token);

        $teams = $this->callTool($token, $session, 'list_teams');
        $this->assertContains($fixtures['team_id'], array_column($teams['data'], 'team_id'));

        $team = $this->callTool($token, $session, 'get_team', ['team_id' => $fixtures['team_id']]);
        $this->assertFalse($team['isError'], $team['text']);
        $this->assertEquals(self::NAME, $team['data']['name']);
        $this->assertEquals(['open' => 1, 'closed' => 1], $team['data']['surveys']);
        $user = (new \Users\Mapper(Env::getDb()))->getById($this->userId);
        $this->assertContains(['user_id' => $this->userId, 'name' => trim($user->getFirstname() . ' ' . $user->getLastname())], $team['data']['owners']);
        $this->assertStringNotContainsString($user->getEmail(), $team['text'], 'No email of the owners');

        $surveys = $this->callTool($token, $session, 'list_surveys', ['team_id' => $fixtures['team_id']]);
        $votes = array_column($surveys['data'], 'votes', 'survey_uuid');
        $this->assertEquals([$fixtures['closed'] => 3, $fixtures['open'] => 2], $votes);

        $open = $this->callTool($token, $session, 'list_surveys', ['team_id' => $fixtures['team_id'], 'status' => 'open']);
        $this->assertEquals([$fixtures['open']], array_column($open['data'], 'survey_uuid'));
    }

    /**
     * Results: aggregated, of a closed survey only; no comment, no per-person data
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function surveyResults(array $fixtures): void
    {
        $token = $fixtures['token']['token'];
        $session = $this->mcpSession($token);

        $results = $this->callTool($token, $session, 'get_survey_results', ['survey_uuid' => $fixtures['closed']]);
        $this->assertFalse($results['isError'], $results['text']);
        $this->assertEquals(3, $results['data']['votes']);
        $this->assertEquals(4.33, $results['data']['average']);
        $this->assertEquals([0, 0, 0, 0, 2, 1], array_column($results['data']['distribution'], 'votes', 'happiness'));
        $this->assertStringNotContainsString(self::COMMENT, $results['text'], 'No comments: get_survey_comments only');
        $this->assertStringNotContainsString('teammate', $results['text'], 'No per-person data');

        //--- Open survey: no results, only the participation
        $open = $this->callTool($token, $session, 'get_survey_results', ['survey_uuid' => $fixtures['open']]);
        $this->assertTrue($open['isError']);
        $this->assertStringContainsString('still open', $open['text']);

        $participation = $this->callTool($token, $session, 'get_open_survey_participation', ['survey_uuid' => $fixtures['open']]);
        $this->assertEquals(['open', 2], [$participation['data']['status'], $participation['data']['votes']]);
        $this->assertArrayNotHasKey('average', $participation['data']);
    }

    /**
     * The morale trend: the closed surveys only
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function moraleTrend(array $fixtures): void
    {
        $token = $fixtures['token']['token'];
        $trend = $this->callTool($token, $this->mcpSession($token), 'get_morale_trend', ['team_id' => $fixtures['team_id']]);

        $this->assertFalse($trend['isError'], $trend['text']);
        $this->assertEquals([$fixtures['closed']], array_column($trend['data']['trend'], 'survey_uuid'), 'Closed surveys only');
        $this->assertEquals(4.33, $trend['data']['trend'][0]['average']);
        $this->assertStringNotContainsString(self::COMMENT, $trend['text']);
    }

    /**
     * The organization: its teams and its trend
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function organization(array $fixtures): void
    {
        $token = $fixtures['token']['token'];
        $session = $this->mcpSession($token);

        $organizations = $this->callTool($token, $session, 'list_organizations');
        $listed = array_column($organizations['data'], 'teams', 'organization_id');
        $this->assertEquals(1, $listed[$fixtures['organization_id']] ?? null, 'The organization, with 1 team');

        $overview = $this->callTool($token, $session, 'get_organization_overview', ['organization_id' => $fixtures['organization_id']]);
        $this->assertFalse($overview['isError'], $overview['text']);
        $this->assertEquals([$fixtures['team_id']], array_column($overview['data']['teams'], 'team_id'));
        $this->assertEquals(3, array_sum(array_column($overview['data']['trend'], 'votes')), 'The votes of the closed survey');
    }

    /**
     * A survey's date: its start, else its creation day (a survey without dates); the same in the three tools, and in
     * the organization's period holding it
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function aSurveysDate(array $fixtures): void
    {
        $db = Env::getDb();
        $uuid = bin2hex(random_bytes(18));
        $db->prepare('insert into survey (uuid, name, is_anonymous, is_closed, team_id, created_on) values (:uuid, :name, 1, 1, :team_id, NOW() - INTERVAL 30 DAY)')
            ->execute(['uuid' => $uuid, 'name' => self::NAME . ' undated', 'team_id' => $fixtures['team_id']]);
        $surveyId = (int) $db->lastInsertId();
        foreach ([3, 3, 3, 3] as $happiness) {
            $db->prepare('insert into vote (survey_id, happiness) values (:survey_id, :happiness)')
                ->execute(['survey_id' => $surveyId, 'happiness' => $happiness]);
        }
        $created = (string) $db->query("select date(created_on) from survey where survey_id = $surveyId")->fetchColumn();
        $started = (string) $db->query('select CURDATE()')->fetchColumn();

        try {
            $token = $fixtures['token']['token'];
            $session = $this->mcpSession($token);
            $dates = [$uuid => $created, $fixtures['closed'] => $started];

            $surveys = $this->callTool($token, $session, 'list_surveys', ['team_id' => $fixtures['team_id'], 'status' => 'closed']);
            $this->assertEquals($dates, array_column($surveys['data'], 'date', 'survey_uuid'), 'list_surveys');
            $this->assertNull(array_column($surveys['data'], 'valid_from', 'survey_uuid')[$uuid], 'valid_from: unchanged, null without dates');

            $trend = $this->callTool($token, $session, 'get_morale_trend', ['team_id' => $fixtures['team_id']]);
            $this->assertEquals($dates, array_column($trend['data']['trend'], 'date', 'survey_uuid'), 'get_morale_trend');

            $history = $this->callTool($token, $session, 'get_comment_history', ['team_id' => $fixtures['team_id']]);
            $this->assertEquals($dates, array_column($history['data']['surveys'], 'date', 'survey_uuid'), 'get_comment_history');

            //--- The organization's period holding that date: the undated survey's 4 votes
            $overview = $this->callTool($token, $session, 'get_organization_overview', ['organization_id' => $fixtures['organization_id']]);
            $periods = array_values(array_filter($overview['data']['trend'], fn (array $period): bool => $period['from'] <= $created && $created <= $period['to']));
            $this->assertCount(1, $periods, $overview['text']);
            $this->assertSame(4, $periods[0]['votes']);
        } finally {
            $db->exec("delete from vote where survey_id = $surveyId");
            $db->exec("delete from survey where survey_id = $surveyId");
        }
    }

    /**
     * Another user: the team, its surveys and the organization are not found, as for an unknown ID
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function anotherUser(array $fixtures): void
    {
        $this->userId = self::USER_2;
        $token = $this->createAccessToken(self::NAME . ' user 2');

        try {
            $session = $this->mcpSession($token['token']);

            $teams = $this->callTool($token['token'], $session, 'list_teams');
            $this->assertNotContains($fixtures['team_id'], array_column($teams['data'], 'team_id'));

            $calls = [
                ['get_team', ['team_id' => $fixtures['team_id']]],
                ['list_surveys', ['team_id' => $fixtures['team_id']]],
                ['get_morale_trend', ['team_id' => $fixtures['team_id']]],
                ['get_survey_results', ['survey_uuid' => $fixtures['closed']]],
                ['get_open_survey_participation', ['survey_uuid' => $fixtures['open']]],
                ['get_organization_overview', ['organization_id' => $fixtures['organization_id']]],
            ];
            foreach ($calls as [$tool, $arguments]) {
                $result = $this->callTool($token['token'], $session, $tool, $arguments);
                $this->assertTrue($result['isError'], "$tool should be refused");
                $this->assertStringContainsString('not found', $result['text'], $tool);
            }

            //--- Same message as an unknown team
            $unknown = $this->callTool($token['token'], $session, 'get_team', ['team_id' => 999999999]);
            $this->assertEquals('Team #999999999 not found', $unknown['text']);
        } finally {
            $this->revokeAccessToken($token);
        }
    }

    /**
     * TEAMS.ADMIN and ORGANIZATIONS.ADMIN read what they don't own, as in the app
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function adminRoles(array $fixtures): void
    {
        $this->userId = self::USER_2;
        $token = $this->createAccessToken(self::NAME . ' admin');

        try {
            $results = $this->withTemporaryRoles(
                self::USER_2,
                [Acl::ROLE_TEAMS_ADMIN, Acl::ROLE_ORGANIZATIONS_ADMIN],
                function () use ($token, $fixtures): array {
                    $session = $this->mcpSession($token['token']);

                    return [
                        'teams'    => $this->callTool($token['token'], $session, 'list_teams'),
                        'team'     => $this->callTool($token['token'], $session, 'get_team', ['team_id' => $fixtures['team_id']]),
                        'overview' => $this->callTool($token['token'], $session, 'get_organization_overview', ['organization_id' => $fixtures['organization_id']]),
                    ];
                }
            );
        } finally {
            $this->revokeAccessToken($token);
        }

        $this->assertContains($fixtures['team_id'], array_column($results['teams']['data'], 'team_id'));
        $this->assertFalse($results['team']['isError'], $results['team']['text']);
        $this->assertFalse($results['overview']['isError'], $results['overview']['text']);
    }

    /**
     * The closed surveys without votes count for 0 in the votes per closed survey: no null, the minimum at 0
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function votesStatisticsWithZeroVoteSurveys(array $fixtures): void
    {
        $db = Env::getDb();
        $token = $fixtures['token']['token'];
        $session = $this->mcpSession($token);
        $closedSurvey = static function (int $teamId, string $name) use ($db): void {
            $db->prepare('insert into survey (uuid, name, is_anonymous, is_closed, team_id) values (:uuid, :name, 1, 1, :team_id)')
                ->execute(['uuid' => bin2hex(random_bytes(18)), 'name' => $name, 'team_id' => $teamId]);
        };

        //--- A team whose only closed survey has no vote: 0, not null
        $db->prepare('insert into team (uuid, name) values (uuid(), :name)')->execute(['name' => self::NAME]);
        $emptyTeamId = (int) $db->lastInsertId();
        $db->prepare("insert into ownership (user_id, resource, team_id) values (:user_id, 'teams', :team_id)")
            ->execute(['user_id' => $this->userId, 'team_id' => $emptyTeamId]);
        $closedSurvey($emptyTeamId, self::NAME . ' no vote');

        $empty = $this->callTool($token, $session, 'get_team', ['team_id' => $emptyTeamId]);
        $this->assertEquals(['min' => 0, 'max' => 0, 'average' => 0], $empty['data']['votes_per_closed_survey']);

        //--- The fixtures' team: its closed survey has 3 votes, a new one none
        $closedSurvey($fixtures['team_id'], self::NAME . ' closed, no vote');

        $team = $this->callTool($token, $session, 'get_team', ['team_id' => $fixtures['team_id']]);
        $this->assertEquals(2, $team['data']['surveys']['closed']);
        $this->assertEquals(['min' => 0, 'max' => 3, 'average' => 1.5], $team['data']['votes_per_closed_survey']);
    }

    /**
     * Owners sharing a name (distinct accounts): each listed once, told apart by their ID, never their email
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function ownersWithTheSameName(array $fixtures): void
    {
        $db = Env::getDb();
        $user = (new \Users\Mapper($db))->getById($this->userId);
        $email = 'mcp-owner-' . bin2hex(random_bytes(4)) . '@example.com';
        $db->prepare('insert into user (uuid, email, firstname, lastname, hash, api_key) values (uuid(), :email, :firstname, :lastname, :hash, uuid())')
            ->execute(['email' => $email, 'firstname' => $user->getFirstname(), 'lastname' => $user->getLastname(), 'hash' => 'x']);
        $twinId = (int) $db->lastInsertId();

        try {
            $db->prepare("insert into ownership (user_id, resource, team_id) values (:user_id, 'teams', :team_id)")
                ->execute(['user_id' => $twinId, 'team_id' => $fixtures['team_id']]);

            $token = $fixtures['token']['token'];
            $team = $this->callTool($token, $this->mcpSession($token), 'get_team', ['team_id' => $fixtures['team_id']]);

            $name = trim($user->getFirstname() . ' ' . $user->getLastname());
            $this->assertEquals(
                [['user_id' => $this->userId, 'name' => $name], ['user_id' => $twinId, 'name' => $name]],
                $team['data']['owners'],
                'Both, by ID'
            );
            $this->assertStringNotContainsString($email, $team['text'], 'Never the email');
        } finally {
            $db->prepare('delete from ownership where user_id = :user_id')->execute(['user_id' => $twinId]);
            $db->prepare('delete from user where user_id = :user_id')->execute(['user_id' => $twinId]);
        }
    }

    /**
     * A user owns a team once: the database refuses a duplicate ownership row (`ownership_team_UNIQUE`)
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function ownershipIsUnique(array $fixtures): void
    {
        $this->expectException(\PDOException::class);
        $this->expectExceptionMessageMatches('/Duplicate entry .* for key .*ownership_team_UNIQUE/');

        Env::getDb()->prepare("insert into ownership (user_id, resource, team_id) values (:user_id, 'teams', :team_id)")
            ->execute(['user_id' => $this->userId, 'team_id' => $fixtures['team_id']]);
    }

    /**
     * Delete the fixtures, revoke the token
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function deleteTheFixtures(array $fixtures): void
    {
        $this->revokeAccessToken($fixtures['token']);
        self::deleteFixtures(Env::getDb());

        $stmt = Env::getDb()->prepare('select count(*) from team where name = :name');
        $stmt->execute(['name' => self::NAME]);
        $this->assertEquals(0, (int) $stmt->fetchColumn());
    }

    /**
     * Delete the fixtures, f.e. left by an interrupted run
     *
     * @param \PDO $db
     */
    private static function deleteFixtures(\PDO $db): void
    {
        $teamIds = 'select team_id from team where name = :name';
        foreach ([
            "delete from vote where survey_id in (select survey_id from survey where team_id in ($teamIds))",
            "delete from survey where team_id in ($teamIds)",
            "delete from organization_team where team_id in ($teamIds)",
            "delete from ownership where team_id in ($teamIds)",
            'delete from organization where name = :name',
            'delete from team where name = :name',
        ] as $sql) {
            $db->prepare($sql)->execute(['name' => self::NAME]);
        }
    }

}
