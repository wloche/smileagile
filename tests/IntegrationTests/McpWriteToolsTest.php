<?php
/**
 * Class McpWriteToolsTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use McpServer\Access;
use McpServer\WriteTools;
use Mcp\Server\Exception\ToolCallException;
use Tests\Core\IntegrationTest;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class McpWriteToolsTest
 *
 * The write tools of the MCP server (#925): only for a `write` token, MCP hints, same permissions as the app, logged;
 * the surveys and the public chart link.
 *
 * Fixtures, created in the database and deleted at the end: two teams of user #1, one with a naming pattern
 * (`%%TEAM%% S%%LAST+1%%`) and one without; a `write` and a `read` token of user #1.
 *
 * @package Tests\IntegrationTests
 */
class McpWriteToolsTest extends IntegrationTest
{
    use McpClientTrait;

    /** User Id to be used for the tests */
    protected ?int $_userId = 1;

    /** @var int Another user, owner of nothing in the fixtures */
    private const USER_2 = 2;

    /** @var string Name of the fixtures */
    private const NAME = 'McpWriteToolsTest';

    /** @var string[] The write tools */
    private const WRITE_TOOLS = ['create_survey', 'close_survey', 'reopen_survey', 'create_chart_link', 'revoke_chart_link'];

    /**
     * Create the fixtures, and a `write` and a `read` token for user #1
     *
     * @return array
     */
    #[Test]
    public function createFixtures(): array
    {
        $db = Env::getDb();
        self::deleteFixtures($db);

        $teams = [];
        foreach (['pattern' => '%%TEAM%% S%%LAST+1%%', 'no_pattern' => null] as $key => $pattern) {
            $db->prepare('insert into team (uuid, name, survey_pattern) values (uuid(), :name, :pattern)')
                ->execute(['name' => self::NAME . ($key === 'pattern' ? '' : ' no pattern'), 'pattern' => $pattern]);
            $teams[$key] = (int) $db->lastInsertId();
            $db->prepare("insert into ownership (user_id, resource, team_id) values (:user_id, 'teams', :team_id)")
                ->execute(['user_id' => $this->_userId, 'team_id' => $teams[$key]]);
        }

        return [
            'teams' => $teams,
            'write' => $this->createAccessToken(self::NAME . ' write', 'write'),
            'read'  => $this->createAccessToken(self::NAME . ' read'),
        ];
    }

    /**
     * A `read` token: the write tools are not listed, and can't be called; nothing is created
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function readToken(array $fixtures): void
    {
        $token = $fixtures['read']['token'];
        $session = $this->mcpSession($token);

        $tools = array_column($this->mcpRequest($token, $session, 'tools/list')['result']['tools'], 'name');
        $this->assertContains('list_surveys', $tools);
        $this->assertEquals([], array_values(array_intersect(self::WRITE_TOOLS, $tools)), 'No write tool listed');

        $calls = [
            ['create_survey', ['team_id' => $fixtures['teams']['pattern'], 'name' => self::NAME . ' read']],
            ['close_survey', ['survey_uuid' => 'any']],
            ['reopen_survey', ['survey_uuid' => 'any']],
            ['create_chart_link', ['team_id' => $fixtures['teams']['pattern']]],
            ['revoke_chart_link', ['team_id' => $fixtures['teams']['pattern']]],
        ];
        foreach ($calls as [$tool, $arguments]) {
            $response = $this->mcpRequest($token, $session, 'tools/call', ['name' => $tool, 'arguments' => $arguments]);
            $this->assertTrue(isset($response['error']) || ($response['result']['isError'] ?? false), "$tool should be refused");
        }

        $this->assertEquals(0, self::countSurveys($fixtures['teams']['pattern']), 'Nothing created');
        $this->assertNull(self::chartToken($fixtures['teams']['pattern']), 'No chart link');
    }

    /**
     * Even if registered by mistake, a write tool refuses a `read` token
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function scopeCheckedAgain(array $fixtures): void
    {
        $tools = new WriteTools(Env::getDb(), new Access(Env::getDb(), $this->_userId), $fixtures['read']['api_token_id'], 'read');

        try {
            $tools->createSurvey($fixtures['teams']['pattern'], self::NAME . ' scope');
            $this->fail('A read token should be refused');
        } catch (ToolCallException $e) {
            $this->assertEquals('This tool needs a personal access token with the "write" scope', $e->getMessage());
        }
        $this->assertEquals(0, self::countSurveys($fixtures['teams']['pattern']));
    }

    /**
     * A `write` token: the write tools are listed, with the MCP hints, besides the read tools
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function writeToolsListed(array $fixtures): void
    {
        $token = $fixtures['write']['token'];
        $tools = array_column($this->mcpRequest($token, $this->mcpSession($token), 'tools/list')['result']['tools'], null, 'name');
        $this->assertArrayHasKey('list_surveys', $tools);

        $hints = static fn (string $name): array => [
            $tools[$name]['annotations']['readOnlyHint'],
            $tools[$name]['annotations']['destructiveHint'],
            $tools[$name]['annotations']['idempotentHint'],
        ];
        $this->assertEquals([false, false, false], $hints('create_survey'), 'create_survey: only adds');
        $this->assertEquals([false, true, true], $hints('close_survey'), 'close_survey: changes a survey');
        $this->assertEquals([false, true, true], $hints('reopen_survey'), 'reopen_survey: changes a survey');
        $this->assertEquals([false, false, true], $hints('create_chart_link'), 'create_chart_link: only adds, returns the existing one');
        $this->assertEquals([false, true, true], $hints('revoke_chart_link'), 'revoke_chart_link: removes');
        $this->assertEquals(['team_id'], $tools['create_survey']['inputSchema']['required']);
    }

    /**
     * Every tool (a `write` token lists them all): what Anthropic's directory asks, its title in its annotations too,
     * the same as the tool's, its read-only and destructive hints, its name 64 characters at most
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function directoryAnnotations(array $fixtures): void
    {
        $token = $fixtures['write']['token'];
        $tools = $this->mcpRequest($token, $this->mcpSession($token), 'tools/list')['result']['tools'];
        $this->assertContains('get_survey_comments', array_column($tools, 'name'));
        $this->assertContains('revoke_chart_link', array_column($tools, 'name'));

        foreach ($tools as $tool) {
            $name = $tool['name'];
            $this->assertLessThanOrEqual(64, strlen($name), $name);
            $this->assertNotEmpty($tool['title'], "$name: title");
            $this->assertSame($tool['title'], $tool['annotations']['title'] ?? null, "$name: annotations.title");
            $this->assertIsBool($tool['annotations']['readOnlyHint'] ?? null, "$name: readOnlyHint");
            $this->assertIsBool($tool['annotations']['destructiveHint'] ?? null, "$name: destructiveHint");
        }
    }

    /**
     * create_survey: named with the team's pattern, or as given; duplicates and a missing pattern refused; logged
     *
     * @param array $fixtures
     *
     * @return string The UUID of the first survey
     */
    #[Test]
    #[Depends('createFixtures')]
    public function createSurvey(array $fixtures): string
    {
        $token = $fixtures['write']['token'];
        $session = $this->mcpSession($token);
        $teamId = $fixtures['teams']['pattern'];

        $first = $this->callTool($token, $session, 'create_survey', ['team_id' => $teamId]);
        $this->assertFalse($first['isError'], $first['text']);
        $this->assertEquals([self::NAME . ' S1', 'open', true], [$first['data']['name'], $first['data']['status'], $first['data']['is_anonymous']]);
        //--- The link to vote points to this environment
        $voteUrl = "http://localhost/views/surveys/{$first['data']['survey_uuid']}/votes";
        $this->assertEquals($voteUrl, $first['data']['vote_url']);
        $this->assertStringContainsString('data-clipboard-text="' . $voteUrl . '"', (string) $this->getHttp()->get('/views/teams')->getBody(), 'My teams: the same link to copy');
        $this->assertEquals(self::NAME . ' S2', $this->callTool($token, $session, 'create_survey', ['team_id' => $teamId])['data']['name'], 'The pattern goes on');

        $named = $this->callTool($token, $session, 'create_survey', ['team_id' => $teamId, 'name' => '  ' . self::NAME . ' named  ']);
        $this->assertEquals(self::NAME . ' named', $named['data']['name']);

        $duplicate = $this->callTool($token, $session, 'create_survey', ['team_id' => $teamId, 'name' => self::NAME . ' named']);
        $this->assertTrue($duplicate['isError']);
        $this->assertEquals('A survey named "' . self::NAME . ' named" already exists in this team', $duplicate['text']);

        $noPattern = $this->callTool($token, $session, 'create_survey', ['team_id' => $fixtures['teams']['no_pattern']]);
        $this->assertTrue($noPattern['isError']);
        $this->assertEquals('This team has no survey naming pattern: give a name', $noPattern['text']);

        //--- In the database: 3 open surveys, each creation logged
        $this->assertEquals(3, self::countSurveys($teamId, false));
        $this->assertEquals(['create_survey', 'create_survey', 'create_survey'], self::accessLog($fixtures['write']['api_token_id']));

        return $first['data']['survey_uuid'];
    }

    /**
     * close_survey / reopen_survey: change the status, idempotent, logged when changed
     *
     * @param array $fixtures
     * @param string $surveyUuid
     */
    #[Test]
    #[Depends('createFixtures')]
    #[Depends('createSurvey')]
    public function closeAndReopen(array $fixtures, string $surveyUuid): void
    {
        $token = $fixtures['write']['token'];
        $session = $this->mcpSession($token);
        $status = static fn (): array => Env::getDb()->query('select is_closed from survey where uuid = ' . Env::getDb()->quote($surveyUuid))->fetchAll(\PDO::FETCH_COLUMN);

        $closed = $this->callTool($token, $session, 'close_survey', ['survey_uuid' => $surveyUuid]);
        $this->assertFalse($closed['isError'], $closed['text']);
        $this->assertEquals(['closed', true, 0], [$closed['data']['status'], $closed['data']['changed'], $closed['data']['votes']]);
        $this->assertEquals([1], $status());
        $this->assertFalse($this->callTool($token, $session, 'get_survey_results', ['survey_uuid' => $surveyUuid])['isError'], 'Results available once closed');

        $again = $this->callTool($token, $session, 'close_survey', ['survey_uuid' => $surveyUuid]);
        $this->assertEquals(['closed', false], [$again['data']['status'], $again['data']['changed']], 'Idempotent');

        $reopened = $this->callTool($token, $session, 'reopen_survey', ['survey_uuid' => $surveyUuid]);
        $this->assertEquals(['open', true], [$reopened['data']['status'], $reopened['data']['changed']]);
        $this->assertEquals([0], $status());

        $this->assertEquals(
            ['create_survey', 'create_survey', 'create_survey', 'close_survey', 'reopen_survey'],
            self::accessLog($fixtures['write']['api_token_id']),
            'Logged when changed'
        );
    }

    /**
     * The public chart link: created once, opens the chart without logging in; revoked, it no longer does (#916); logged
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function chartLink(array $fixtures): void
    {
        $token = $fixtures['write']['token'];
        $session = $this->mcpSession($token);
        $teamId = $fixtures['teams']['pattern'];

        $created = $this->callTool($token, $session, 'create_chart_link', ['team_id' => $teamId]);
        $this->assertFalse($created['isError'], $created['text']);
        $this->assertTrue($created['data']['created']);
        $url = $created['data']['url'];
        $this->assertStringStartsWith("http://localhost/views/teams/$teamId/chart/token/", $url, 'The host of the MCP request');
        $this->assertEquals(self::chartToken($teamId), substr($url, strrpos($url, '/') + 1), 'The stored token');
        $expires = new \DateTimeImmutable($created['data']['expires_on']);
        $this->assertGreaterThan(new \DateTimeImmutable('+5 months'), $expires);
        $this->assertLessThan(new \DateTimeImmutable('+7 months'), $expires);

        $this->assertEquals([200, 'image/png'], self::open($url), 'Opens the chart, without logging in');

        $again = $this->callTool($token, $session, 'create_chart_link', ['team_id' => $teamId]);
        $this->assertEquals([false, $url], [$again['data']['created'], $again['data']['url']], 'The existing link');

        $revoked = $this->callTool($token, $session, 'revoke_chart_link', ['team_id' => $teamId]);
        $this->assertTrue($revoked['data']['revoked']);
        $this->assertNull(self::chartToken($teamId));
        $this->assertEquals(403, self::open($url)[0], 'Revoked (#916)');
        $this->assertFalse($this->callTool($token, $session, 'revoke_chart_link', ['team_id' => $teamId])['data']['revoked'], 'Idempotent');

        //--- Logged when changed, with the team
        $stmt = Env::getDb()->prepare("select tool, team_id, survey_id from mcp_access_log where api_token_id = :id and tool like '%chart_link' order by mcp_access_log_id");
        $stmt->execute(['id' => $fixtures['write']['api_token_id']]);
        $this->assertEquals([
            ['tool' => 'create_chart_link', 'team_id' => $teamId, 'survey_id' => null],
            ['tool' => 'revoke_chart_link', 'team_id' => $teamId, 'survey_id' => null],
        ], array_map(static fn (array $row): array => ['tool' => $row['tool'], 'team_id' => (int) $row['team_id'], 'survey_id' => $row['survey_id']], $stmt->fetchAll(\PDO::FETCH_ASSOC)));
    }

    /**
     * Another user, with a `write` token: the team and the survey are not found; nothing changes
     *
     * @param array $fixtures
     * @param string $surveyUuid
     */
    #[Test]
    #[Depends('createFixtures')]
    #[Depends('createSurvey')]
    public function anotherUser(array $fixtures, string $surveyUuid): void
    {
        $this->_userId = self::USER_2;
        $token = $this->createAccessToken(self::NAME . ' user 2', 'write');

        try {
            $session = $this->mcpSession($token['token']);
            $create = $this->callTool($token['token'], $session, 'create_survey', ['team_id' => $fixtures['teams']['pattern'], 'name' => self::NAME . ' user 2']);
            $close = $this->callTool($token['token'], $session, 'close_survey', ['survey_uuid' => $surveyUuid]);
            $chart = $this->callTool($token['token'], $session, 'create_chart_link', ['team_id' => $fixtures['teams']['pattern']]);
        } finally {
            $this->revokeAccessToken($token);
        }

        $this->assertEquals("Team #{$fixtures['teams']['pattern']} not found", $create['text']);
        $this->assertEquals("Survey $surveyUuid not found", $close['text']);
        $this->assertEquals("Team #{$fixtures['teams']['pattern']} not found", $chart['text']);
        $this->assertNull(self::chartToken($fixtures['teams']['pattern']), 'No chart link');
        $this->assertEquals(3, self::countSurveys($fixtures['teams']['pattern'], false), 'Nothing created nor closed');
        $this->assertEquals([], self::accessLog($token['api_token_id']));
    }

    /**
     * Delete the fixtures, revoke the tokens
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function deleteTheFixtures(array $fixtures): void
    {
        $this->revokeAccessToken($fixtures['write']);
        $this->revokeAccessToken($fixtures['read']);
        self::deleteFixtures(Env::getDb());

        $stmt = Env::getDb()->prepare('select count(*) from team where name like :name');
        $stmt->execute(['name' => self::NAME . '%']);
        $this->assertEquals(0, (int) $stmt->fetchColumn());
        $this->assertEquals([], self::accessLog($fixtures['write']['api_token_id']), 'Deleted with the surveys');
    }

    /**
     * Number of surveys of a team
     *
     * @param int $teamId
     * @param bool|null $closed Null: all
     *
     * @return int
     */
    private static function countSurveys(int $teamId, ?bool $closed = null): int
    {
        $stmt = Env::getDb()->prepare('select count(*) from survey where team_id = :team_id' . ($closed === null ? '' : ' and is_closed = ' . (int) $closed));
        $stmt->execute(['team_id' => $teamId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * The team's stored chart token
     *
     * @param int $teamId
     *
     * @return string|null
     */
    private static function chartToken(int $teamId): ?string
    {
        $stmt = Env::getDb()->prepare("select jwt from token where resource = 'teams' and team_id = :team_id");
        $stmt->execute(['team_id' => $teamId]);

        return $stmt->fetchColumn() ?: null;
    }

    /**
     * Open a URL without logging in
     *
     * @param string $url
     *
     * @return array{0: int, 1: string} HTTP status, content type
     */
    private static function open(string $url): array
    {
        $response = (new \GuzzleHttp\Client(['http_errors' => false, 'allow_redirects' => false]))->get($url);

        return [$response->getStatusCode(), $response->getHeaderLine('Content-Type')];
    }

    /**
     * The tools logged for a token, the oldest first
     *
     * @param int $apiTokenId
     *
     * @return string[]
     */
    private static function accessLog(int $apiTokenId): array
    {
        $stmt = Env::getDb()->prepare('select tool from mcp_access_log where api_token_id = :id order by mcp_access_log_id');
        $stmt->execute(['id' => $apiTokenId]);

        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    /**
     * Delete the fixtures, f.e. left by an interrupted run
     *
     * @param \PDO $db
     */
    private static function deleteFixtures(\PDO $db): void
    {
        $teamIds = 'select team_id from team where name like :name';
        foreach ([
            "delete from vote where survey_id in (select survey_id from survey where team_id in ($teamIds))",
            "delete from survey where team_id in ($teamIds)",
            "delete from token where team_id in ($teamIds)",
            "delete from ownership where team_id in ($teamIds)",
            'delete from team where name like :name',
        ] as $sql) {
            $db->prepare($sql)->execute(['name' => self::NAME . '%']);
        }
    }

}
