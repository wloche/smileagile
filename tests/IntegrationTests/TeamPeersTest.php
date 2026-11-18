<?php
/**
 * Class TeamPeersTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use PHPUnit\Framework\Attributes\AfterClass;
use PHPUnit\Framework\Attributes\BeforeClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\HttpClient;
use Tests\Core\IntegrationTest;

/**
 * Class TeamPeersTest
 *
 * The teams shared with the peers ("Teams from my teammates"): a teammate (the same email domain as an owner who shares
 * their teams) reads a shared team and adds it to their list, nothing else: no change to the team, its surveys, its
 * chart link nor its owners, nor through their AI assistant (the MCP tools check the same rights). Once added, an owner
 * as the others. Someone of another domain: nothing.
 *
 * Fixtures: three users with a `team-peers-test-` email (the owner sharing, a teammate, an outsider), the owner's team
 * and its survey created through the API; deleted before and after.
 *
 * @package Tests\IntegrationTests
 */
class TeamPeersTest extends IntegrationTest
{

    use McpClientTrait;

    /** Not used: each request is one of the fixtures' users */
    protected ?int $userId = 1;

    /** Prefix of the fixtures */
    private const string PREFIX = 'team-peers-test-';

    /** The owner's and the teammate's email domain */
    private const string DOMAIN = '@team-peers-test.example';

    /**
     * Delete the fixtures (a team goes with its last owner)
     */
    #[BeforeClass]
    #[AfterClass]
    public static function deleteFixtures(): void
    {
        $db = Env::getDb();
        foreach ($db->query("SELECT user_id FROM user WHERE email LIKE '" . self::PREFIX . "%'")->fetchAll(\PDO::FETCH_COLUMN) as $userId) {
            (new \Users\Deletion($db))->delete((new \Users\Mapper($db))->getById((int) $userId));
        }
    }

    /**
     * A teammate: the reads allowed, every change refused, as an outsider is refused everything; then they add the team
     * to their list (themselves only, never another user) and get the owners' rights
     */
    #[Test]
    public function teammate(): void
    {
        $owner = $this->user('owner', self::PREFIX . 'owner' . self::DOMAIN, true);
        $teammate = $this->user('teammate', self::PREFIX . 'teammate' . self::DOMAIN, false);
        $outsider = $this->user('outsider', self::PREFIX . 'outsider@other-domain.example', false);

        //--- The owner's team and survey
        $team = $this->json($this->as($owner)->post('/api/teams', ['json' => ['name' => self::PREFIX . 'team']]), 201);
        $teamId = (int) $team['team_id'];
        $survey = $this->json($this->as($owner)->post("/api/teams/$teamId/surveys", ['json' => ['name' => 'Sprint 1']]), 201);
        $ownership = $this->json($this->as($owner)->get("/api/teams/$teamId/ownership"), 200)[0];

        $requests = $this->requests($teamId, (string) $survey['uuid'], (int) $ownership['ownership_id'], (int) $outsider->getId());

        //--- The teammate: the reads only
        $this->assertSame([
            'GET team' => 200, 'GET owners' => 200, 'GET surveys' => 200, 'GET morale' => 200, 'GET chart' => 200,
            'GET comments' => 200,
            'GET settings' => 403, 'GET export' => 403, 'GET chart link' => 403, 'PUT team' => 403,
            'POST survey' => 403, 'PATCH survey' => 403, 'DELETE survey' => 403, 'POST chart link' => 403,
            'POST another owner' => 403, 'PATCH owner' => 403, 'DELETE owner' => 403, 'PUT owners' => 403,
            'DELETE team' => 403,
        ], $this->statuses($teammate, $requests));

        //--- An outsider: nothing
        $this->assertSame(
            array_fill_keys(array_keys($requests), 403),
            $this->statuses($outsider, $requests)
        );

        //--- Unchanged: its name, its survey open, its only owner
        $db = Env::getDb();
        $this->assertSame(self::PREFIX . 'team', (new \Teams\Mapper($db))->getById($teamId)->getName());
        $this->assertSame([(int) $owner->getId()], (new \Ownership\Mapper($db))->getByTeamId($teamId)->getUserIds(\Auth\Acl::RESOURCE_TEAMS));

        //--- Their AI assistant (a write token): reads the team, changes nothing
        $token = (string) $this->json($this->as($teammate)->post('/api/users/current/tokens', ['json' => ['name' => self::PREFIX . 'token', 'scope' => 'write']]), 201)['token'];
        $session = $this->mcpSession($token);
        $this->assertFalse($this->callTool($token, $session, 'get_team', ['team_id' => $teamId])['isError'], 'Reads the team');
        $this->assertSame("Team #$teamId not found", $this->callTool($token, $session, 'create_survey', ['team_id' => $teamId, 'name' => 'Sprint 2'])['text']);
        $this->assertSame("Survey {$survey['uuid']} not found", $this->callTool($token, $session, 'close_survey', ['survey_uuid' => $survey['uuid']])['text']);
        $this->assertSame("Team #$teamId not found", $this->callTool($token, $session, 'create_chart_link', ['team_id' => $teamId])['text']);
        $this->assertCount(1, (new \Surveys\Mapper($db))->getByTeamId($teamId), 'No survey created');

        //--- The teammate adds the team to their list (the teams page's button): themselves, then an owner
        $added = $this->as($teammate)->post("/api/teams/$teamId/ownership", ['json' => [
            'user_id' => 'current', 'resource' => 'teams', 'team_id' => $teamId, 'organization_id' => null,
        ]]);
        $this->assertSame(201, $added->getStatusCode(), (string) $added->getBody());
        $renamed = $this->as($teammate)->put("/api/teams/$teamId", ['json' => ['name' => self::PREFIX . 'team, renamed']]);
        $this->assertSame(200, $renamed->getStatusCode(), 'An owner now');
    }

    /**
     * The requests on a team, by name: [method, path, body]
     *
     * @return array<string, array{0: string, 1: string, 2?: mixed}>
     */
    private function requests(int $teamId, string $surveyUuid, int $ownershipId, int $otherUserId): array
    {
        return [
            'GET team'           => ['GET', "/api/teams/$teamId"],
            'GET owners'         => ['GET', "/api/teams/$teamId/ownership"],
            'GET surveys'        => ['GET', "/api/teams/$teamId/surveys"],
            'GET morale'         => ['GET', "/views/teams/$teamId/morale"],
            'GET chart'          => ['GET', "/views/teams/$teamId/chart"],
            'GET comments'       => ['GET', "/views/teams/$teamId/comments"],
            'GET settings'       => ['GET', "/views/teams/$teamId"],
            'GET export'         => ['GET', "/api/teams/$teamId/export"],
            'GET chart link'     => ['GET', "/api/teams/$teamId/token"],
            'PUT team'           => ['PUT', "/api/teams/$teamId", ['name' => self::PREFIX . 'renamed']],
            'POST survey'        => ['POST', "/api/teams/$teamId/surveys", ['name' => 'Sprint 2']],
            'PATCH survey'       => ['PATCH', "/api/teams/$teamId/surveys/$surveyUuid", [['op' => 'replace', 'path' => '/is_closed', 'value' => true]]],
            'DELETE survey'      => ['DELETE', "/api/teams/$teamId/surveys/$surveyUuid"],
            'POST chart link'    => ['POST', "/api/teams/$teamId/token"],
            'POST another owner' => ['POST', "/api/teams/$teamId/ownership", ['user_id' => $otherUserId, 'resource' => 'teams', 'team_id' => $teamId, 'organization_id' => null]],
            'PATCH owner'        => ['PATCH', "/api/teams/$teamId/ownership/$ownershipId", [['op' => 'replace', 'path' => '/is_favorite', 'value' => true]]],
            'DELETE owner'       => ['DELETE', "/api/teams/$teamId/ownership/$ownershipId"],
            'PUT owners'         => ['PUT', "/api/teams/$teamId/ownership", [['user_id' => $otherUserId, 'resource' => 'teams', 'team_id' => $teamId, 'organization_id' => null]]],
            'DELETE team'        => ['DELETE', "/api/teams/$teamId"],
        ];
    }

    /**
     * The status code of each request, as a user
     *
     * @param \Users\Entity $user
     * @param array<string, array{0: string, 1: string, 2?: mixed}> $requests
     *
     * @return array<string, int>
     */
    private function statuses(\Users\Entity $user, array $requests): array
    {
        $statuses = [];
        foreach ($requests as $name => $request) {
            $options = array_key_exists(2, $request) ? ['json' => $request[2]] : [];
            $statuses[$name] = $this->as($user)->request($request[0], $request[1], $options)->getStatusCode();
        }

        return $statuses;
    }

    /**
     * A user, a Scrum Master (TEAMS.OWNER)
     */
    private function user(string $firstname, string $email, bool $sharing): \Users\Entity
    {
        $db = Env::getDb();
        $db->prepare("INSERT INTO user (uuid, api_key, email, firstname, lastname, hash, is_email_validated, is_active, is_sharing_teams_with_peers)
            VALUES (UUID(), UUID(), :email, :firstname, 'Peers', '', 1, 1, :sharing)")
            ->execute(['email' => $email, 'firstname' => $firstname, 'sharing' => (int) $sharing]);
        $userId = (int) $db->lastInsertId();
        $db->prepare('INSERT INTO role (user_id, role) VALUES (:user_id, :role)')
            ->execute(['user_id' => $userId, 'role' => \Auth\Acl::ROLE_TEAMS_OWNER]);

        return (new \Users\Mapper($db))->getById($userId);
    }

    /**
     * An HTTP client signed in as a user, the errors as responses
     */
    private function as(\Users\Entity $user): HttpClient
    {
        return (new HttpClient(['base_uri' => 'http://localhost/', 'allow_redirects' => false, 'http_errors' => false]))
            ->withDomainName('http://localhost/')
            ->withTest($this)
            ->withUser($user)
            ->withDb(Env::getDb());
    }

    /**
     * A response's JSON, its status checked
     *
     * @return array<mixed>
     */
    private function json(\Psr\Http\Message\ResponseInterface $response, int $status): array
    {
        $body = (string) $response->getBody();
        $this->assertSame($status, $response->getStatusCode(), $body);

        return (array) json_decode($body, true);
    }

}
