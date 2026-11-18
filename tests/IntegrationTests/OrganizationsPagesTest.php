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
 * hidden numbers never sent to the browser
 *
 * @package Tests\IntegrationTests
 */
class OrganizationsPagesTest extends IntegrationTest
{
    /** The organization's owner (the tests' user) */
    protected ?int $_userId = 1;

    /** @var string The fixtures' names */
    private const PREFIX = 'organizations-pages-test-';

    #[BeforeClass]
    #[AfterClass]
    public static function deleteFixtures(): void
    {
        $db = Env::getDb();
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
            ->execute(['user' => $this->_userId, 'name' => self::PREFIX . 'org']);
        $organizationId = (int) $db->lastInsertId();

        foreach (['big' => [4, 5], 'small' => [0, 1], 'medium' => [2, 3]] as $name => [$score, $votes]) {
            $db->prepare("INSERT INTO team (uuid, name) VALUES (UUID(), :name)")->execute(['name' => self::PREFIX . $name]);
            $teamId = (int) $db->lastInsertId();
            $db->prepare("INSERT INTO ownership (user_id, resource, team_id) VALUES (:user, 'teams', :team)")
                ->execute(['user' => $this->_userId, 'team' => $teamId]);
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
        $db->prepare("INSERT INTO user (uuid, api_key, email, firstname, lastname, hash, is_email_validated, is_active)
            VALUES (UUID(), UUID(), :email, 'Org', 'Owner', '', 1, 1)")->execute(['email' => self::PREFIX . 'owner@example.com']);
        $ownerId = (int) $db->lastInsertId();
        $db->prepare("INSERT INTO organization (user_id, uuid, name, day_shift, aggregated_weeks) VALUES (:user, UUID(), :name, 0, 1)")
            ->execute(['user' => $ownerId, 'name' => self::PREFIX . 'theirs']);
        $organizationId = (int) $db->lastInsertId();

        $html = $this->withTemporaryRoles($this->_userId, [\Auth\Acl::ROLE_ORGANIZATIONS_ADMIN], fn () =>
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

        $response = $this->getHttp()->get("/views/organizations/$organizationId/chart?lang=en&nb_periods=4");
        $this->assertSame(200, $response->getStatusCode());
        $svg = (string) $response->getBody();
        $this->assertStringContainsString('>Oct 5<', $svg, 'The period labelled with its first day');
    }
}
