<?php
/**
 * Class OrganizationsPagesTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use PHPUnit\Framework\Attributes\AfterClass;
use PHPUnit\Framework\Attributes\BeforeClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class OrganizationsPagesTest
 *
 * The organizations' cards and morale page: their periods as dates, a big team shown, a small one hidden, and the
 * hidden numbers never sent to the browser; with teams the viewer doesn't own, the hidden numbers not revealed by the
 * viewer's own teams (the page, the AI assistants' overview), nor by removing a team; its chart shared as a public link
 * by an owner of every team only
 *
 * @package Tests\IntegrationTests
 */
class OrganizationsPagesTest extends IntegrationTest
{
    use McpClientTrait;

    /** The organization's owner (the tests' user) */
    protected ?int $userId = 1;

    /** @var string The fixtures' names */
    private const PREFIX = 'organizations-pages-test-';

    /** @var int A user owning a department of its team and of a team of user #1 */
    private const USER_2 = 2;

    #[BeforeClass]
    #[AfterClass]
    public static function deleteFixtures(): void
    {
        $db = Env::getDb();
        $db->exec("DELETE t FROM token t JOIN organization o ON o.organization_id = t.organization_id WHERE o.name LIKE '" . self::PREFIX . "%'");
        $db->exec("DELETE ot FROM organization_team ot JOIN organization o ON o.organization_id = ot.organization_id WHERE o.name LIKE '" . self::PREFIX . "%'");
        $db->exec("DELETE FROM organization WHERE name LIKE '" . self::PREFIX . "%'");
        $db->exec("DELETE v FROM vote v JOIN survey s ON s.survey_id = v.survey_id JOIN team t ON t.team_id = s.team_id WHERE t.name LIKE '" . self::PREFIX . "%'");
        $db->exec("DELETE s FROM survey s JOIN team t ON t.team_id = s.team_id WHERE t.name LIKE '" . self::PREFIX . "%'");
        $db->exec("DELETE o FROM ownership o JOIN team t ON t.team_id = o.team_id WHERE t.name LIKE '" . self::PREFIX . "%'");
        $db->exec("DELETE FROM team WHERE name LIKE '" . self::PREFIX . "%'");
        foreach ($db->query("SELECT user_id FROM user WHERE email LIKE '" . self::PREFIX . "%'")->fetchAll(\PDO::FETCH_COLUMN) as $userId) {
            (new \Users\Deletion($db))->delete((new \Users\Mapper($db))->getById($userId));
        }
    }

    /**
     * An organization of 3 teams, a closed survey each on Wed Oct 7, 2026: "big" 5 votes (score 4), "small" 1 vote
     * (score 0), "medium" 3 votes (score 2)
     *
     * @return int The organization's ID
     */
    private function organization(): int
    {
        self::deleteFixtures();
        $db = Env::getDb();
        $db->prepare("INSERT INTO organization (user_id, uuid, name, day_shift, aggregated_weeks) VALUES (:user, UUID(), :name, 0, 1)")
            ->execute(['user' => $this->userId, 'name' => self::PREFIX . 'org']);
        $organizationId = (int) $db->lastInsertId();

        foreach (['big' => [4, 5], 'small' => [0, 1], 'medium' => [2, 3]] as $name => [$score, $votes]) {
            $db->prepare("INSERT INTO team (uuid, name) VALUES (UUID(), :name)")->execute(['name' => self::PREFIX . $name]);
            $teamId = (int) $db->lastInsertId();
            $db->prepare("INSERT INTO ownership (user_id, resource, team_id) VALUES (:user, 'teams', :team)")
                ->execute(['user' => $this->userId, 'team' => $teamId]);
            $db->prepare("INSERT INTO organization_team (organization_id, team_id) VALUES (:org, :team)")
                ->execute(['org' => $organizationId, 'team' => $teamId]);
            $db->prepare("INSERT INTO survey (uuid, name, is_anonymous, is_closed, team_id, valid_from) VALUES (UUID(), :name, 1, 1, :team, '2026-10-07')")
                ->execute(['name' => "$name Sprint 1", 'team' => $teamId]);
            $surveyId = (int) $db->lastInsertId();
            for ($i = 0; $i < $votes; ++$i) {
                $db->prepare("INSERT INTO vote (survey_id, happiness) VALUES (:survey, :score)")->execute(['survey' => $surveyId, 'score' => $score]);
            }
        }

        return $organizationId;
    }

    #[Test]
    public function theMoralePageHidesTheSmallTeams(): void
    {
        $organizationId = $this->organization();

        $html = (string) $this->getHttp()->get("/views/organizations/$organizationId/morale?lang=en")->getBody();
        $this->assertMatchesRegularExpression('#<script type="application/json" id="morale-data">(.+?)</script>#s', $html);
        preg_match('#<script type="application/json" id="morale-data">(.+?)</script>#s', $html, $data);
        $periods = json_decode($data[1], true, 512, JSON_THROW_ON_ERROR);

        $this->assertCount(1, $periods);
        $period = $periods[0];
        $this->assertSame('Oct 5 – Oct 11, 2026', $period['name'], 'The ISO week, as dates');
        $this->assertSame(9, $period['total'], "The organization's votes: all of them");
        $this->assertSame([1, 0, 3, 0, 5, 0], $period['counts']);

        $teams = array_column($period['teams'], null, 'name');
        $this->assertFalse($teams[self::PREFIX . 'big']['hidden']);
        $this->assertSame(5, $teams[self::PREFIX . 'big']['total']);
        //--- "small" (1 vote) hidden; then "medium" with it: the total minus "big" would reveal 1 vote
        foreach (['small', 'medium'] as $name) {
            $this->assertTrue($teams[self::PREFIX . $name]['hidden'], $name);
            $this->assertNull($teams[self::PREFIX . $name]['counts'], $name);
            $this->assertNull($teams[self::PREFIX . $name]['total'], $name);
            $this->assertNull($teams[self::PREFIX . $name]['average'], $name);
        }
        $this->assertStringNotContainsString('"total":1,', $data[1], "The small team's vote count never sent");
    }

    #[Test]
    public function theListHasACardPerOrganization(): void
    {
        $organizationId = $this->organization();

        $html = (string) $this->getHttp()->get('/views/organizations?lang=en')->getBody();

        $this->assertStringContainsString('id="organization-' . $organizationId . '"', $html);
        $start = strpos($html, 'id="organization-' . $organizationId . '"');
        $card = substr($html, $start, (int) strpos($html, '</article>', $start) - $start);
        $this->assertStringContainsString('href="/views/organizations/' . $organizationId . '/morale"', $card);
        $this->assertStringContainsString('Oct 5 – Oct 11, 2026', $card);
        //--- The teams' chips: "small" hidden (its last survey: 1 vote)
        $this->assertMatchesRegularExpression('#' . self::PREFIX . 'small</span>\s*<span class="has-text-grey" title="Fewer than 3 votes">&lt;3</span>#', $card);
    }

    #[Test]
    public function anotherUsersOrganizationIsAnAdministratorsReadOnlyCard(): void
    {
        self::deleteFixtures();
        $db = Env::getDb();
        $db->prepare("INSERT INTO user (uuid, email, firstname, lastname, hash, is_email_validated, is_active)
            VALUES (UUID(), :email, 'Org', 'Owner', '', 1, 1)")->execute(['email' => self::PREFIX . 'owner@example.com']);
        $ownerId = (int) $db->lastInsertId();
        $db->prepare("INSERT INTO organization (user_id, uuid, name, day_shift, aggregated_weeks) VALUES (:user, UUID(), :name, 0, 1)")
            ->execute(['user' => $ownerId, 'name' => self::PREFIX . 'theirs']);
        $organizationId = (int) $db->lastInsertId();

        $html = $this->withTemporaryRoles($this->userId, [\Auth\Acl::ROLE_ORGANIZATIONS_ADMIN], fn () =>
            (string) $this->getHttp()->get('/views/organizations?lang=en')->getBody());

        $administered = substr($html, (int) strpos($html, 'for="organizations-administered"'));
        $this->assertStringContainsString('id="organization-' . $organizationId . '"', $administered, 'In the administrators\' view');
        $start = strpos($html, 'id="organization-' . $organizationId . '"');
        $card = substr($html, (int) strrpos(substr($html, 0, $start), '<article'), 2000);
        $card = substr($card, 0, (int) strpos($card, '</article>'));
        $this->assertStringContainsString('is-readonly', $card);
        $this->assertStringNotContainsString('href="/views/organizations/' . $organizationId . '"', $card, 'No settings');
        $this->assertStringContainsString('Org Owner', $card, 'Its owner');
    }

    #[Test]
    public function theChartIsDatedAndUsesTheOrganizationsDayShift(): void
    {
        $organizationId = $this->organization();
        Env::getDb()->prepare('UPDATE organization SET chart_filename = :name WHERE organization_id = :id')
            ->execute(['name' => '%%NAME%%.svg', 'id' => $organizationId]);

        $response = $this->getHttp()->get("/views/organizations/$organizationId/chart?lang=en&nb_periods=4");
        $this->assertSame(200, $response->getStatusCode());
        $svg = (string) $response->getBody();
        $this->assertStringContainsString('>Oct 5<', $svg, 'The period labelled with its first day');
    }

    /**
     * The department's chart: a PNG by default (its file name's), its file name cleaned and with its extension
     */
    #[Test]
    public function theChartsFilenameIsCleaned(): void
    {
        $organizationId = $this->organization();

        foreach ([
            'a";x=y.svg'         => 'inline; filename="axy.png"',
            "a\nb"               => 'inline; filename="a-b.png"',
            'Mythical Créatures' => "inline; filename=\"Mythical-Cr_atures.png\"; filename*=UTF-8''Mythical-Cr%C3%A9atures.png",
            ''                   => 'inline; filename="happiness.png"',
        ] as $filename => $expected) {
            $response = $this->getHttp()->get("/views/organizations/$organizationId/chart?filename=" . rawurlencode((string) $filename), ['http_errors' => false]);
            $this->assertSame(200, $response->getStatusCode(), (string) $filename);
            $this->assertSame('image/png', $response->getHeaderLine('Content-Type'));
            $this->assertSame($expected, $response->getHeaderLine('Content-Disposition'), (string) $filename);
        }
    }

    /**
     * The department's chart in its file name's format, as a team's: PNG or SVG
     */
    #[Test]
    public function theChartsFormatIsItsFilenames(): void
    {
        $organizationId = $this->organization();

        foreach (['%%NAME%% Happiness.png' => 'image/png', '%%NAME%% Happiness.svg' => 'image/svg+xml', '' => 'image/png'] as $name => $type) {
            Env::getDb()->prepare('UPDATE organization SET chart_filename = :name WHERE organization_id = :id')
                ->execute(['name' => $name, 'id' => $organizationId]);

            $response = $this->getHttp()->get("/views/organizations/$organizationId/chart");
            $this->assertSame($type, $response->getHeaderLine('Content-Type'), $name);
            $this->assertSame($type === 'image/png' ? "\x89PNG" : '<?xm', substr((string) $response->getBody(), 0, 4), $name);
        }
    }

    /**
     * A department of user #2: its team "mine" (5 votes, score 4) and user #1's "theirs" (2 votes, scores 1 and 2), a
     * closed survey each on Wed Oct 7, 2026; the user #2 of the test, a department owner
     *
     * @return array{0: int, 1: int, 2: int} The organization's ID, "mine"'s, "theirs"'
     */
    private function mixedOrganization(): array
    {
        self::deleteFixtures();
        $db = Env::getDb();
        $db->prepare("INSERT INTO organization (user_id, uuid, name, day_shift, aggregated_weeks) VALUES (:user, UUID(), :name, 0, 1)")
            ->execute(['user' => self::USER_2, 'name' => self::PREFIX . 'mixed']);
        $organizationId = (int) $db->lastInsertId();

        $ids = [];
        foreach (['mine' => [self::USER_2, [4, 4, 4, 4, 4]], 'theirs' => [1, [1, 2]]] as $name => [$owner, $scores]) {
            $db->prepare("INSERT INTO team (uuid, name) VALUES (UUID(), :name)")->execute(['name' => self::PREFIX . $name]);
            $teamId = $ids[] = (int) $db->lastInsertId();
            $db->prepare("INSERT INTO ownership (user_id, resource, team_id) VALUES (:user, 'teams', :team)")
                ->execute(['user' => $owner, 'team' => $teamId]);
            $db->prepare("INSERT INTO organization_team (organization_id, team_id) VALUES (:org, :team)")
                ->execute(['org' => $organizationId, 'team' => $teamId]);
            $db->prepare("INSERT INTO survey (uuid, name, is_anonymous, is_closed, team_id, valid_from) VALUES (UUID(), :name, 1, 1, :team, '2026-10-07')")
                ->execute(['name' => "$name Sprint 1", 'team' => $teamId]);
            $surveyId = (int) $db->lastInsertId();
            foreach ($scores as $score) {
                $db->prepare("INSERT INTO vote (survey_id, happiness) VALUES (:survey, :score)")->execute(['survey' => $surveyId, 'score' => $score]);
            }
        }
        $this->userId = self::USER_2;

        return [$organizationId, $ids[0], $ids[1]];
    }

    /**
     * The owner of "mine" knows its 5 votes: the period's split and average, minus "mine", would reveal "theirs": hidden,
     * on the page and in the AI assistants' overview
     */
    #[Test]
    public function theViewersOwnTeamsDontRevealAHiddenOne(): void
    {
        [$organizationId] = $this->mixedOrganization();

        [$html, $overview] = $this->withTemporaryRoles(self::USER_2, [\Auth\Acl::ROLE_ORGANIZATIONS_OWNER], function () use ($organizationId): array {
            $html = (string) $this->getHttp()->get("/views/organizations/$organizationId/morale?lang=en")->getBody();
            $token = $this->createAccessToken(self::PREFIX . 'mcp');
            try {
                $overview = $this->callTool($token['token'], $this->mcpSession($token['token']), 'get_organization_overview', ['organization_id' => $organizationId]);
            } finally {
                $this->revokeAccessToken($token);
            }

            return [$html, $overview];
        });

        preg_match('#<script type="application/json" id="morale-data">(.+?)</script>#s', $html, $data);
        [$period] = json_decode($data[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue($period['hidden']);
        $this->assertNull($period['counts']);
        $this->assertNull($period['average']);
        $this->assertSame([true, true], array_column($period['teams'], 'hidden'));

        $this->assertFalse($overview['isError'], $overview['text']);
        [$trend] = $overview['data']['trend'];
        $this->assertSame(7, $trend['votes']);
        $this->assertNull($trend['average']);
    }

    /**
     * The AI assistants' overview shows what the morale page shows, to the same user: the periods and their teams, the
     * hidden ones included; "theirs", a team the department's owner can't read, with its figures
     */
    #[Test]
    public function theOverviewShowsWhatThePageShows(): void
    {
        [$organizationId, $mine, $theirs] = $this->mixedOrganization();

        //--- 4 weeks before (the usual ranges), then a dip of "mine" after the hidden week
        $db = Env::getDb();
        $sprints = ['2026-09-07' => [4, 3], '2026-09-14' => [4, 3], '2026-09-21' => [4, 4], '2026-09-28' => [4, 3], '2026-10-14' => [1, 5]];
        foreach ($sprints as $date => $scores) {
            foreach ([$mine => [$scores[0], 5], $theirs => [$scores[1], 4]] as $teamId => [$score, $votes]) {
                $db->prepare("INSERT INTO survey (uuid, name, is_anonymous, is_closed, team_id, valid_from) VALUES (UUID(), :name, 1, 1, :team, :date)")
                    ->execute(['name' => "Sprint $date", 'team' => $teamId, 'date' => $date]);
                $surveyId = (int) $db->lastInsertId();
                for ($i = 0; $i < $votes; ++$i) {
                    $db->prepare("INSERT INTO vote (survey_id, happiness) VALUES (:survey, :score)")->execute(['survey' => $surveyId, 'score' => $score]);
                }
            }
        }

        [$html, $overview, $trend] = $this->withTemporaryRoles(self::USER_2, [\Auth\Acl::ROLE_ORGANIZATIONS_OWNER], function () use ($organizationId, $theirs): array {
            $html = (string) $this->getHttp()->get("/views/organizations/$organizationId/morale?lang=en&nb_periods=10")->getBody();
            $token = $this->createAccessToken(self::PREFIX . 'mcp');
            try {
                $session = $this->mcpSession($token['token']);
                $overview = $this->callTool($token['token'], $session, 'get_organization_overview', ['organization_id' => $organizationId, 'periods' => 10]);
                $trend = $this->callTool($token['token'], $session, 'get_morale_trend', ['team_id' => $theirs]);
            } finally {
                $this->revokeAccessToken($token);
            }

            return [$html, $overview, $trend];
        });

        preg_match('#<script type="application/json" id="morale-data">(.+?)</script>#s', $html, $data);
        $periods = json_decode($data[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertFalse($overview['isError'], $overview['text']);
        $this->assertCount(6, $periods);

        //--- The page's figures, under the tools' names
        $distribution = fn (?array $counts): ?array => $counts === null ? null
            : array_map(fn (int $happiness, int $votes): array => ['happiness' => $happiness, 'votes' => $votes], array_keys($counts), $counts);
        $status = fn (array $row): ?string => $row['average'] === null ? null : [1 => 'above', -1 => 'below', 0 => 'usual'][$row['status']];
        $expected = array_map(fn (array $period): array => [
            'period'       => $period['name'],
            'from'         => $period['from'],
            'to'           => $period['to'],
            'surveys'      => array_sum(array_map(fn (array $team): int => count($team['surveys']), $period['teams'])),
            'votes'        => $period['total'],
            'distribution' => $distribution($period['counts']),
            'average'      => $period['average'],
            'status'       => $status($period),
            'hidden'       => $period['hidden'],
            'teams'        => array_map(fn (array $team): array => [
                'team_id'      => $team['id'],
                'name'         => $team['name'],
                'surveys'      => $team['surveys'],
                'votes'        => $team['total'],
                'distribution' => $distribution($team['counts']),
                'average'      => $team['average'],
                'status'       => $status($team),
                'hidden'       => $team['hidden'],
            ], $period['teams']),
        ], $periods);
        $this->assertEquals($expected, $overview['data']['trend']);

        //--- Its cases: the hidden week; "theirs" shown though not the viewer's; the dip, below the usual range
        $byFrom = array_column($overview['data']['trend'], null, 'from');
        $this->assertTrue($byFrom['2026-10-05']['hidden']);
        $this->assertNull($byFrom['2026-10-05']['distribution']);
        $last = array_column($byFrom['2026-10-12']['teams'], null, 'team_id');
        $this->assertSame([5, 'below'], [$last[$mine]['votes'], $last[$mine]['status']]);
        $this->assertEquals([4, 5, 'above'], [$last[$theirs]['votes'], $last[$theirs]['average'], $last[$theirs]['status']]);
        $this->assertTrue($trend['isError'], "\"theirs\"' own trend: not the viewer's");
    }

    /**
     * Removing "theirs" would show its hidden votes (the periods before and after): refused, nothing changed; kept by
     * the form, which sends it back
     */
    #[Test]
    public function aTeamNotYoursCantBeRemoved(): void
    {
        [$organizationId, $mine, $theirs] = $this->mixedOrganization();
        $uri = "/api/organizations/$organizationId";

        [$refused, $kept, $form] = $this->withTemporaryRoles(self::USER_2, [\Auth\Acl::ROLE_ORGANIZATIONS_OWNER], fn (): array => [
            $this->getHttp()->put($uri, ['http_errors' => false, 'json' => ['name' => self::PREFIX . 'renamed', 'teams' => [$mine]]]),
            $this->getHttp()->put($uri, ['http_errors' => false, 'json' => ['name' => self::PREFIX . 'mixed', 'teams' => [$mine, $theirs]]]),
            (string) $this->getHttp()->get("/views/organizations/$organizationId?lang=en")->getBody(),
        ]);

        $this->assertSame(403, $refused->getStatusCode());
        $this->assertStringContainsString("#$theirs", (string) $refused->getBody());
        $this->assertStringContainsString('administrator', (string) $refused->getBody());
        $stmt = Env::getDb()->prepare('SELECT name FROM organization WHERE organization_id = ?');
        $stmt->execute([$organizationId]);
        $this->assertSame(self::PREFIX . 'mixed', $stmt->fetchColumn(), 'Refused before any change');
        $this->assertSame(200, $kept->getStatusCode(), 'Kept: fine');
        $this->assertSame([$mine, $theirs], $this->teamsOf($organizationId));

        $this->assertStringContainsString('<input name="teams[]" type="hidden" value="' . $theirs . '"/>', $form, 'The form sends it back');
        $this->assertStringContainsString('Not yours: ask an administrator to remove it.', $form);
    }

    /**
     * A TEAMS.ADMIN reads every team: it removes one it doesn't own
     */
    #[Test]
    public function anAdministratorRemovesATeam(): void
    {
        [$organizationId, $mine, $theirs] = $this->mixedOrganization();
        $this->userId = self::USER_2;

        $response = $this->withTemporaryRoles(self::USER_2, [\Auth\Acl::ROLE_ORGANIZATIONS_OWNER, \Auth\Acl::ROLE_TEAMS_ADMIN], fn () =>
            $this->getHttp()->put("/api/organizations/$organizationId", ['http_errors' => false, 'json' => ['name' => self::PREFIX . 'mixed', 'teams' => [$mine]]]));

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame([$mine], $this->teamsOf($organizationId));
        $this->assertNotContains($theirs, $this->teamsOf($organizationId));
    }

    /**
     * A department's public link: published by its owner (every team theirs), drawn with no viewer even signed in (the
     * owner's chart), not cached; revoked, refused at once
     */
    #[Test]
    public function theDepartmentsLinkIsPublishedThenRevoked(): void
    {
        $organizationId = $this->organization();
        $api = "/api/organizations/$organizationId/token";

        $this->assertSame(404, $this->getHttp()->get($api, ['http_errors' => false])->getStatusCode(), 'None yet');
        $this->assertStringContainsString('aria-controls="chart-link"', $this->sharePanelButton($organizationId), 'Shared by its owner');

        $created = $this->getHttp()->post($api, ['http_errors' => false]);
        $this->assertSame(201, $created->getStatusCode(), (string) $created->getBody());
        $link = json_decode((string) $created->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('organizations', $link['resource']);
        $this->assertStringContainsString("/views/organizations/$organizationId/chart/token/", $link['url']);
        $this->assertNotEmpty($link['expires_on']);
        $this->assertArrayNotHasKey('user_id', $link, 'Its publisher not exposed');

        $read = json_decode((string) $this->getHttp()->get($api)->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($link['url'], $read['url']);
        $this->assertSame([], $read['not_owned_teams']);

        //--- Anyone: the owner's chart (every team theirs: the same hiding), not cached; signed in, the same
        $public = $this->publicChart($link['url']);
        $this->assertSame(200, $public->getStatusCode());
        $this->assertSame('image/png', $public->getHeaderLine('Content-Type'));
        $this->assertSame(\Auth\CacheControl::NO_CACHE, $public->getHeaderLine('Cache-Control'));
        $owners = (string) $this->getHttp()->get("/views/organizations/$organizationId/chart")->getBody();
        $this->assertSame($owners, (string) $public->getBody(), "The owner's chart");
        $this->assertSame($owners, (string) $this->getHttp()->get((string) parse_url($link['url'], PHP_URL_PATH))->getBody(), 'Signed in: the same');

        $this->assertSame(204, $this->getHttp()->delete($api)->getStatusCode());
        $this->assertSame(403, $this->publicChart($link['url'])->getStatusCode(), 'Revoked: refused at once');
        $this->assertSame(404, $this->getHttp()->get($api, ['http_errors' => false])->getStatusCode());
    }

    /**
     * A department's link: published by an owner of every team only (the Share button greyed, the others named); once a
     * team isn't its publisher's, refused, the panel saying why, the button kept to revoke it
     */
    #[Test]
    public function onlyAnOwnerOfEveryTeamSharesTheDepartment(): void
    {
        [$organizationId, , $theirs] = $this->mixedOrganization();
        $api = "/api/organizations/$organizationId/token";
        $db = Env::getDb();

        $this->withTemporaryRoles(self::USER_2, [\Auth\Acl::ROLE_ORGANIZATIONS_OWNER], function () use ($organizationId, $api, $theirs, $db): void {
            //--- "theirs" is user #1's: refused, the button greyed with the reason
            $refused = $this->getHttp()->post($api, ['http_errors' => false]);
            $this->assertSame(403, $refused->getStatusCode());
            $this->assertStringContainsString(self::PREFIX . 'theirs', (string) $refused->getBody());
            $button = $this->sharePanelButton($organizationId);
            $this->assertStringContainsString('disabled', $button);
            $this->assertStringContainsString(self::PREFIX . 'theirs', $button, 'Why');

            //--- Theirs too: published
            $db->prepare("INSERT INTO ownership (user_id, resource, team_id) VALUES (:user, 'teams', :team)")
                ->execute(['user' => self::USER_2, 'team' => $theirs]);
            $created = $this->getHttp()->post($api, ['http_errors' => false]);
            $this->assertSame(201, $created->getStatusCode(), (string) $created->getBody());
            $url = json_decode((string) $created->getBody(), true, 512, JSON_THROW_ON_ERROR)['url'];
            $this->assertSame(200, $this->publicChart($url)->getStatusCode());

            //--- No longer theirs: the link refused, the panel says why, the button open to revoke it
            $db->prepare("DELETE FROM ownership WHERE user_id = :user AND resource = 'teams' AND team_id = :team")
                ->execute(['user' => self::USER_2, 'team' => $theirs]);
            $this->assertSame(403, $this->publicChart($url)->getStatusCode());
            $read = json_decode((string) $this->getHttp()->get($api)->getBody(), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame([self::PREFIX . 'theirs'], $read['not_owned_teams']);
            $this->assertStringNotContainsString('disabled', $this->sharePanelButton($organizationId), 'Open, to revoke it');
            $this->assertSame(204, $this->getHttp()->delete($api)->getStatusCode());
        });
    }

    /**
     * The morale page's "Share the chart" button
     *
     * @param int $organizationId
     * @return string Its HTML, after the Download button: with a greyed one's reason
     */
    private function sharePanelButton(int $organizationId): string
    {
        $html = (string) $this->getHttp()->get("/views/organizations/$organizationId/morale?lang=en")->getBody();
        $this->assertStringContainsString('id="chart-link-toggle"', $html, 'A Share button');
        $from = (int) strpos($html, 'id="morale-download"');

        return substr($html, $from, (int) strpos($html, 'id="chart-link"', $from) - $from);
    }

    /**
     * A public link opened without signing in
     *
     * @param string $url
     * @return \Psr\Http\Message\ResponseInterface
     */
    private function publicChart(string $url): \Psr\Http\Message\ResponseInterface
    {
        return (new \GuzzleHttp\Client(['http_errors' => false, 'allow_redirects' => false]))->get($url);
    }

    /**
     * An organization's teams
     *
     * @param int $organizationId
     * @return int[]
     */
    private function teamsOf(int $organizationId): array
    {
        $stmt = Env::getDb()->prepare('SELECT team_id FROM organization_team WHERE organization_id = ? ORDER BY team_id');
        $stmt->execute([$organizationId]);

        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }
}
