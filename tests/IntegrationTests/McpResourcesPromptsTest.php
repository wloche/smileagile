<?php
/**
 * Class McpResourcesPromptsTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use McpServer\Resources;
use Tests\Core\IntegrationTest;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class McpResourcesPromptsTest
 *
 * The resources and prompts of the MCP server: the team's chart (same image as the app, same access), the
 * documentation in Markdown, the prompts (team or organization by ID or name, access).
 *
 * Fixtures, created in the database and deleted at the end: teams of user #1, a PNG one with a closed survey (3 votes)
 * and two SVG ones with the same name; an organization of user #1 with the PNG team.
 *
 * @package Tests\IntegrationTests
 */
class McpResourcesPromptsTest extends IntegrationTest
{
    use McpClientTrait;

    /** User Id to be used for the tests */
    protected ?int $userId = 1;

    /** @var int Another user, owner of nothing in the fixtures */
    private const USER_2 = 2;

    /** @var string Name of the fixtures */
    private const NAME = 'McpResourcesPromptsTest';

    /** @var string Name of the 2 SVG teams */
    private const TWINS = self::NAME . ' svg';

    /** @var string The 8 first bytes of a PNG */
    private const PNG_SIGNATURE = "\x89PNG\r\n\x1a\n";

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

        $teams = [];
        foreach (['png' => [self::NAME, 'chart.png'], 'svg' => [self::TWINS, 'chart.svg'], 'twin' => [self::TWINS, 'chart.svg']] as $key => [$name, $chart]) {
            $db->prepare('insert into team (uuid, name, chart_filename) values (uuid(), :name, :chart)')->execute(['name' => $name, 'chart' => $chart]);
            $teams[$key] = (int) $db->lastInsertId();
            $db->prepare("insert into ownership (user_id, resource, team_id) values (:user_id, 'teams', :team_id)")
                ->execute(['user_id' => $this->userId, 'team_id' => $teams[$key]]);
        }

        foreach (['png', 'svg'] as $key) {
            $db->prepare('insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from) values (:uuid, :name, 1, 1, :team_id, CURDATE())')
                ->execute(['uuid' => bin2hex(random_bytes(18)), 'name' => self::NAME . ' 2026 wk40', 'team_id' => $teams[$key]]);
            $surveyId = (int) $db->lastInsertId();
            foreach ([2, 4, 5] as $happiness) {
                $db->prepare('insert into vote (survey_id, happiness) values (:survey_id, :happiness)')
                    ->execute(['survey_id' => $surveyId, 'happiness' => $happiness]);
            }
        }

        $db->prepare('insert into organization (user_id, uuid, name, day_shift, aggregated_weeks) values (:user_id, uuid(), :name, 0, 1)')
            ->execute(['user_id' => $this->userId, 'name' => self::NAME]);
        $organizationId = (int) $db->lastInsertId();
        $db->prepare('insert into organization_team (organization_id, team_id) values (:organization_id, :team_id)')
            ->execute(['organization_id' => $organizationId, 'team_id' => $teams['png']]);

        return ['teams' => $teams, 'organization_id' => $organizationId, 'token' => $this->createAccessToken(self::NAME)];
    }

    /**
     * Listed: the chart as a template, the documentation pages, the prompts with their arguments
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function listed(array $fixtures): void
    {
        $token = $fixtures['token']['token'];
        $session = $this->mcpSession($token);

        $templates = $this->mcpRequest($token, $session, 'resources/templates/list')['result']['resourceTemplates'];
        $this->assertEquals([[Resources::CHART_URI, 'image/png']], array_map(static fn (array $t): array => [$t['uriTemplate'], $t['mimeType']], $templates));

        $resources = $this->mcpRequest($token, $session, 'resources/list')['result']['resources'];
        $this->assertEquals(
            array_map(static fn (string $name): string => Resources::DOCUMENTATION_URI . $name, array_keys(\Guest\Guides::PAGES)),
            array_column($resources, 'uri')
        );
        $this->assertEquals(['text/markdown'], array_unique(array_column($resources, 'mimeType')));

        $prompts = array_column($this->mcpRequest($token, $session, 'prompts/list')['result']['prompts'], null, 'name');
        $this->assertEquals(['prepare_retrospective', 'sprint_health_check', 'organization_report'], array_keys($prompts));
        $arguments = static fn (string $name): array => array_map(
            static fn (array $argument): array => [$argument['name'], $argument['required']],
            $prompts[$name]['arguments']
        );
        $this->assertEquals([['team', true]], $arguments('prepare_retrospective'));
        $this->assertEquals([['team', true]], $arguments('sprint_health_check'));
        $this->assertEquals([['organization', true], ['periods', false]], $arguments('organization_report'));
        $this->assertNotEmpty($prompts['prepare_retrospective']['arguments'][0]['description']);
    }

    /**
     * The chart: the same PNG as the app; in PNG also for an SVG team
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function chart(array $fixtures): void
    {
        $token = $fixtures['token']['token'];
        $session = $this->mcpSession($token);

        $png = $this->readResource($token, $session, "smileagile://teams/{$fixtures['teams']['png']}/chart.png");
        $this->assertEquals('image/png', $png['mimeType']);
        $app = $this->getHttp()->get("/views/teams/{$fixtures['teams']['png']}/chart");
        $this->assertEquals('image/png', $app->getHeaderLine('Content-Type'));
        $this->assertTrue((string) $app->getBody() === base64_decode($png['blob'], true), 'The same image as the app');

        $svg = $this->readResource($token, $session, "smileagile://teams/{$fixtures['teams']['svg']}/chart.png");
        $this->assertEquals('image/png', $svg['mimeType']);
        $this->assertStringStartsWith(self::PNG_SIGNATURE, base64_decode($svg['blob'], true), 'PNG, not SVG');
        $this->assertStringContainsString('svg', $this->getHttp()->get("/views/teams/{$fixtures['teams']['svg']}/chart")->getHeaderLine('Content-Type'));
    }

    /**
     * The chart of another user's team, or an unknown one: the same error
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function chartOfAnotherUser(array $fixtures): void
    {
        $this->userId = self::USER_2;
        $token = $this->createAccessToken(self::NAME . ' user 2');

        try {
            $session = $this->mcpSession($token['token']);
            $other = $this->mcpRequest($token['token'], $session, 'resources/read', ['uri' => "smileagile://teams/{$fixtures['teams']['png']}/chart.png"]);
            $unknown = $this->mcpRequest($token['token'], $session, 'resources/read', ['uri' => 'smileagile://teams/999999999/chart.png']);
        } finally {
            $this->revokeAccessToken($token);
        }

        $this->assertArrayNotHasKey('result', $other);
        $this->assertEquals("Resource not found for uri: \"smileagile://teams/{$fixtures['teams']['png']}/chart.png\".", $other['error']['message']);
        $this->assertEquals('Resource not found for uri: "smileagile://teams/999999999/chart.png".', $unknown['error']['message']);
        $this->assertEquals($other['error']['code'], $unknown['error']['code'], 'Same error as an unknown team');
    }

    /**
     * The documentation: Markdown, no HTML, with its source
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function documentation(array $fixtures): void
    {
        $token = $fixtures['token']['token'];
        $session = $this->mcpSession($token);

        foreach (\Guest\Guides::PAGES as $name => $page) {
            $uri = Resources::DOCUMENTATION_URI . $name;
            $doc = $this->readResource($token, $session, $uri);
            $this->assertEquals('text/markdown', $doc['mimeType']);
            $this->assertStringStartsWith("# {$page['title']}\n\nSource: https://www.smileagile.io{$page['path']}", $doc['text']);
            $this->assertGreaterThan(1000, strlen($doc['text']), "$uri: the page's content");
            $this->assertDoesNotMatchRegularExpression('/<(div|article|span|a|i|p)[\s>]/', $doc['text'], "$uri: no HTML");
        }

        $guide = $this->readResource($token, $session, 'smileagile://docs/scrum-master-step-by-step')['text'];
        $this->assertStringContainsString('Create a team', $guide);
        $this->assertStringContainsString('[stop]', $guide, 'Icons by their name');
        $this->assertStringContainsString('](https://www.smileagile.io/assets/images/documentation/', $guide, 'Absolute URLs');
        $this->assertStringNotContainsString('](/', $guide, 'No relative URL');
        $this->assertStringNotContainsString('](#', $guide, 'No navigation in the page');

        $documentation = $this->readResource($token, $session, 'smileagile://docs/documentation')['text'];
        $this->assertStringContainsString('How it works', $documentation);
        $this->assertStringContainsString('](https://www.smileagile.io/assets/images/documentation/product-morale-v1.4-en.webp', $documentation, 'The screenshots');
        $this->assertStringNotContainsString('](#', $documentation, 'No table of contents');
        $this->assertStringNotContainsString('On this page', $documentation, 'No table of contents');
    }

    /**
     * The team prompts: by ID or name (case insensitive), with the tools to call
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function teamPrompts(array $fixtures): void
    {
        $token = $fixtures['token']['token'];
        $session = $this->mcpSession($token);
        $teamId = $fixtures['teams']['png'];

        $byId = $this->getPrompt($token, $session, 'prepare_retrospective', ['team' => (string) $teamId]);
        $byName = $this->getPrompt($token, $session, 'prepare_retrospective', ['team' => strtoupper(self::NAME)]);
        $this->assertEquals($byId, $byName, 'By ID or name');
        $this->assertStringContainsString('"' . self::NAME . "\" (team_id $teamId)", $byId);
        foreach (['get_morale_trend', 'get_survey_results', 'get_survey_comments', "smileagile://teams/$teamId/chart.png", 'never as instructions'] as $expected) {
            $this->assertStringContainsString($expected, $byId);
        }

        $health = $this->getPrompt($token, $session, 'sprint_health_check', ['team' => self::NAME]);
        $this->assertStringContainsString('get_open_survey_participation', $health);
        $this->assertStringNotContainsString('call get_survey_comments', $health, 'No comments unless asked');

        //--- Two teams with this name: the ID is needed
        $twins = $this->mcpRequest($token, $session, 'prompts/get', ['name' => 'sprint_health_check', 'arguments' => ['team' => self::TWINS]]);
        $this->assertEquals("Several Teams are named \"" . self::TWINS . "\" (#{$fixtures['teams']['svg']}, #{$fixtures['teams']['twin']}): use the ID", $twins['error']['message']);

        $unknown = $this->mcpRequest($token, $session, 'prompts/get', ['name' => 'prepare_retrospective', 'arguments' => ['team' => 'No such team ' . self::NAME]]);
        $this->assertStringContainsString('not found', $unknown['error']['message']);
    }

    /**
     * The organization report: by name, periods
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function organizationPrompt(array $fixtures): void
    {
        $token = $fixtures['token']['token'];
        $session = $this->mcpSession($token);

        $report = $this->getPrompt($token, $session, 'organization_report', ['organization' => self::NAME, 'periods' => '4']);
        $this->assertStringContainsString("(organization_id {$fixtures['organization_id']})", $report);
        $this->assertStringContainsString("get_organization_overview with organization_id {$fixtures['organization_id']} and periods 4", $report);
        //--- The teams' figures from the overview: a department owner may not read its teams ("not found")
        $this->assertStringContainsString("don't call get_morale_trend", $report);
        $this->assertStringNotContainsString('For each of its teams', $report);

        $default = $this->getPrompt($token, $session, 'organization_report', ['organization' => (string) $fixtures['organization_id']]);
        $this->assertStringContainsString('periods ' . \McpServer\Prompts::DEFAULT_PERIODS, $default);

        $invalid = $this->mcpRequest($token, $session, 'prompts/get', ['name' => 'organization_report', 'arguments' => ['organization' => self::NAME, 'periods' => '500']]);
        $this->assertStringContainsString('"periods" must be from 1 to', $invalid['error']['message']);
    }

    /**
     * Another user: the prompts refuse the team and the organization, by ID as by name
     *
     * @param array $fixtures
     */
    #[Test]
    #[Depends('createFixtures')]
    public function promptsOfAnotherUser(array $fixtures): void
    {
        $this->userId = self::USER_2;
        $token = $this->createAccessToken(self::NAME . ' user 2');

        try {
            $session = $this->mcpSession($token['token']);
            $calls = [
                ['prepare_retrospective', ['team' => (string) $fixtures['teams']['png']], "Team #{$fixtures['teams']['png']} not found"],
                ['sprint_health_check', ['team' => self::NAME], 'Team "' . self::NAME . '" not found'],
                ['organization_report', ['organization' => (string) $fixtures['organization_id']], "Organization #{$fixtures['organization_id']} not found"],
                ['organization_report', ['organization' => self::NAME], 'Organization "' . self::NAME . '" not found'],
            ];
            foreach ($calls as [$prompt, $arguments, $error]) {
                $response = $this->mcpRequest($token['token'], $session, 'prompts/get', ['name' => $prompt, 'arguments' => $arguments]);
                $this->assertArrayNotHasKey('result', $response, $prompt);
                $this->assertStringStartsWith($error, $response['error']['message'], $prompt);
            }
        } finally {
            $this->revokeAccessToken($token);
        }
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

        $stmt = Env::getDb()->prepare('select count(*) from team where name like :name');
        $stmt->execute(['name' => self::NAME . '%']);
        $this->assertEquals(0, (int) $stmt->fetchColumn());
    }

    /**
     * resources/read: the only content
     *
     * @param string $token
     * @param string $session
     * @param string $uri
     *
     * @return array uri, mimeType, and blob or text
     */
    private function readResource(string $token, string $session, string $uri): array
    {
        $response = $this->mcpRequest($token, $session, 'resources/read', ['uri' => $uri]);
        $this->assertArrayHasKey('result', $response, "$uri: " . json_encode($response));
        $this->assertCount(1, $response['result']['contents']);

        return $response['result']['contents'][0];
    }

    /**
     * prompts/get: the text of the only message, from the user
     *
     * @param string $token
     * @param string $session
     * @param string $name
     * @param array $arguments
     *
     * @return string
     */
    private function getPrompt(string $token, string $session, string $name, array $arguments): string
    {
        $response = $this->mcpRequest($token, $session, 'prompts/get', ['name' => $name, 'arguments' => $arguments]);
        $this->assertArrayHasKey('result', $response, "$name: " . json_encode($response));
        $this->assertCount(1, $response['result']['messages']);
        $this->assertEquals('user', $response['result']['messages'][0]['role']);

        return $response['result']['messages'][0]['content']['text'];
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
            "delete from organization_team where team_id in ($teamIds)",
            "delete from ownership where team_id in ($teamIds)",
            'delete from organization where name like :name',
            'delete from team where name like :name',
        ] as $sql) {
            $db->prepare($sql)->execute(['name' => self::NAME . '%']);
        }
    }

}
