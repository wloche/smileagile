<?php
/**
 * Class VoteTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Exception\Range;
use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Exception\BadResponseException;
use PHPUnit\Framework\TestCase;
use Tests\Core\IntegrationTest;
use \Core\Env;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class VoteTest
 *
 * @package Tests\IntegrationTests
 */
class VoteTest extends IntegrationTest
{

    /** User Id to be used for the tests */
    protected ?int $userId = 1;

    /**
     * Initiate Surveys testing by creating a team
     *
     * @uses \Tests\IntegrationTests\TeamTest::postTeam()
     *
     * @return \Teams\Entity
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    public function initiateTeam(): \Teams\Entity
    {
        $teamTest = new TeamTest('postTeam');
        $teamTest->setUp();
        $team = $teamTest->postTeam();
        $teamTest->tearDown();

        $this->assertIsInt($team->getId());

        return $team;
    }

    /**
     * Initiate Surveys testing by creating a team
     *
     * @uses \Tests\IntegrationTests\TeamTest::postTeam()
     *
     * @param \Teams\Entity $team
     *
     * @return \Surveys\Entity
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiateTeam')]
    public function initiateSurvey(\Teams\Entity $team): \Surveys\Entity
    {
        $teamTest = new SurveyTest('postSurvey');
        $teamTest->setUp();
        $survey = $teamTest->postSurvey($team);
        $teamTest->tearDown();

        $this->assertIsInt($survey->getId());

        return $survey;
    }

    /**
     * The vote page, for a guest: the logo only (no menu, no sign up), the six moods as cards, the privacy note; in a
     * vote page's language too
     *
     * @param \Surveys\Entity $survey
     */
    #[Test]
    #[Depends('initiateSurvey')]
    public function getVotePage(\Surveys\Entity $survey): void
    {
        $guest = new \GuzzleHttp\Client(['base_uri' => 'http://localhost/', 'http_errors' => false]);
        $html = (string) $guest->get('/views/surveys/' . $survey->getUuid() . '/votes?lang=en')->getBody();

        $this->assertStringContainsString('class="navbar is-focused', $html);
        $this->assertStringNotContainsString('navbar-menu', $html, 'No menu while voting');
        $this->assertStringNotContainsString('id="signup"', $html);
        $this->assertSame(6, substr_count($html, 'class="mood-input" type="radio" name="happiness"'));
        foreach (range(0, 5) as $vote) {
            $this->assertStringContainsString('name="happiness" value="' . $vote . '"', $html);
        }
        $this->assertStringContainsString('Your vote is 100% anonymous. No account needed.', $html);
        $this->assertStringContainsString('Want to track the morale of your own team?', $html);
        //--- The vote's state before the page is drawn (no flash of the form once voted): this survey's stored vote
        $this->assertStringContainsString('localStorage.getItem("' . $survey->getUuid() . '")', $html);
        $this->assertLessThan(strpos($html, '</head>'), strpos($html, "setAttribute('data-vote'"), 'In <head>, before the page');

        $html = (string) $guest->get('/views/surveys/' . $survey->getUuid() . '/votes?lang=de')->getBody();
        $this->assertStringContainsString('Ihre Stimme ist zu 100 % anonym.', $html);
        //--- Its description the site's (its own line, translated), the old one gone
        $this->assertStringContainsString('<meta name="description" content="SmileAgile ist ein einfaches, anonymes Tool für Scrum Master: die Stimmung des Teams, Sprint für Sprint, und bessere Retrospektiven." />', $html);
        $this->assertStringNotContainsString('Employee Retention', $html);
        //--- Its sharing tags in German, the 7 other languages as alternates
        $this->assertStringContainsString('<meta property="og:locale" content="de_DE" />', $html);
        $this->assertSame(7, substr_count($html, 'og:locale:alternate'));
        $this->assertStringContainsString('<meta property="og:locale:alternate" content="te_IN" />', $html);
    }

    /**
     * Valid votes
     *
     * @return array
     */
    public static function validVotesProvider(): array
    {
        return [
            [4, 'Super duper happy!'],
            [0, 'Damned not happy!'],
            [1, 'Super unhappy!'],
            [5, 'Insanely happy!!!'],
            [3, 'So so happy!!!'],
            [2, 'So so unhappy!!!'],
            [4, 'Très très content... pour un français ;)'],
            [3, str_pad('TEST 500c',  500, '___')],
        ];
    }

    /**
     * Serial valid vote poster :)
     *
     * @param int $happiness Happiness (from invalidVotesProvider())
     * @param string $comment Comment (from invalidVotesProvider())
     * @param \Surveys\Entity $survey Survey
     *
     * @return \Votes\Entity
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiateSurvey')]
    #[DataProvider('validVotesProvider')]
    public function postValidVotes(int $happiness, string $comment, \Surveys\Entity $survey): \Votes\Entity
    {
        try {
            //# http://{{domain}}/surveys/{{survey_uuid}}/votes?happiness=5&comment=Yahoo
            $response = $this->getHttp()->post('/surveys/' . $survey->getUuid() . '/votes',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => ['happiness' => $happiness, 'comment' => $comment]
                ]
            );
        } catch (BadResponseException $e) {
            $this->fail('Cannot create a vote: ' . $e->getMessage());
        }

        //--- Basic
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        try {
            $vote = new \Votes\Entity($json);
        } catch (\Exception $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasProperty('vote_id', $vote);
        $this->assertIsInt($vote->getVoteId(), 'vote_id is supposed to be an INT');

        $this->assertObjectHasProperty('survey_id', $vote);
        $this->assertEquals($survey->getSurveyId(), $vote->getSurveyId());

        $this->assertObjectHasProperty('teammate_id', $vote);
        $this->assertNull($vote->getTeammateId(), 'teammate_id must be null as votes are anonymous');

        $this->assertObjectHasProperty('happiness', $vote);
        $this->assertEquals($happiness, $vote->getHappiness());

        $this->assertObjectHasProperty('comment', $vote);
        $this->assertEquals($comment, $vote->getComment());

        $this->assertObjectHasProperty('undo_token', $vote);
        $this->assertMatchesRegularExpression('/[a-z0-9]{36}/', $vote->getUndoToken());

        return $vote;
    }

    /**
     * Invalid votes
     *
     * @return array
     */
    public static function invalidVotesProvider(): array
    {
        return [
            [-1, 'Cannot handle negative vote!', 416],
            [6, '6 is too much', 416],
            [null, 'Happiness is mandatory', 416],
            [2.4, 'Must be an INT', 416],
            ['re', 'No strings allowed', 416],
            [3, str_pad('TEST 501c',  501, '___'), 416],
            [3, ['Not', 'a text'], 416],
        ];
    }

    /**
     * Serial invalid vote poster :)
     *
     * @param mixed           $happiness Happiness, any value sent (from invalidVotesProvider())
     * @param string|array    $comment   Comment (from invalidVotesProvider())
     * @param int             $errorCode HTTP Error Core (from invalidVotesProvider())
     * @param \Surveys\Entity $survey    Survey
     */
    #[Test]
    #[Depends('initiateSurvey')]
    #[DataProvider('invalidVotesProvider')]
    public function postInvalidVotes(mixed $happiness, string|array $comment, int $errorCode, \Surveys\Entity $survey): void
    {
        try {
            //# http://{{domain}}/surveys/{{survey_uuid}}/votes?happiness=5&comment=Yahoo
            $response = $this->getHttp()->post('/surveys/' . $survey->getUuid() . '/votes',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => ['happiness' => $happiness, 'comment' => $comment]
                ]
            );

            $this->fail("Expected the HTTP error code: $errorCode, got {$response->getStatusCode()}");
        } catch (\Exception $e) {
            $this->assertEquals($errorCode, $e->getCode(), 'Wrongly HTTP error code expected');
        }
    }

    /**
     * Invalid survey UUID vote
     */
    #[Test]
    public function postInvalidSurveyUuid(): void
    {
        try {
            $response = $this->getHttp()->post('/surveys/zz00zzz/votes',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => ['happiness' => 1, 'comment' => 'wrong UUID']
                ]
            );

            $this->fail("Expected the HTTP error code: 404, got {$response->getStatusCode()}");
        } catch (\Exception $e) {
            $this->assertEquals(404, $e->getCode(), 'Wrongly HTTP error code expected');
        }
    }

    /**
     * Get the morale chart for the team (no closed survey)
     *
     * @param \Teams\Entity $team
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiateTeam')]
    public function getEmptyChart(\Teams\Entity $team): void
    {
        $response = $this->getHttp()->get("/views/teams/{$team->getId()}/chart?filename=just-be-happy.png");
        $this->assertEquals(200, $response->getStatusCode(), 'Wrongly HTTP error code expected');
        $this->assertEquals(
            'image/png',
            $response->getHeader('Content-Type')[0],
            'Wrongly Content-Type expected');
        $this->assertEquals(
            'inline; filename="just-be-happy.png"',
            $response->getHeader('Content-Disposition')[0],
            'Wrongly Content-Disposition expected');
    }

    /**
     * Get no comments for the team (no closed survey)
     *
     * @param \Teams\Entity $team
     * s
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiateTeam')]
    public function getNoComments(\Teams\Entity $team): void
    {
        $response = $this->getHttp()->get("/views/teams/{$team->getId()}/comments");
        $this->assertEquals(200, $response->getStatusCode(), 'Wrongly HTTP error code expected');
        $this->assertEquals(
            'text/html; charset=UTF-8',
            $response->getHeader('Content-Type')[0],
            'Wrongly Content-Type expected');
        $this->assertStringContainsString('You have no votes on this team', (string) $response->getBody());
    }

    /**
     * Test PATCH /api/surveys/{survey_uuid}
     *
     * @param \Surveys\Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiateSurvey')]
    #[Depends('initiateTeam')]
    public function closeSurvey(\Surveys\Entity $survey, \Teams\Entity $team): void
    {
        $teamTest = new SurveyTest('closeSurvey');
        $teamTest->setUp();
        $teamTest->closeSurvey($survey, $team);
        $teamTest->tearDown();
    }

    /**
     * Serial valid vote poster... but on closed survey
     *
     * @param int $happiness Happiness (from invalidVotesProvider())
     * @param string $comment Comment (from invalidVotesProvider())
     * @param \Surveys\Entity $survey Survey
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiateSurvey')]
    #[DataProvider('validVotesProvider')]
    public function postValidVotesOnClosedSurvey(int $happiness, string $comment, \Surveys\Entity $survey): void
    {
        try {
            $response = $this->getHttp()->post('/surveys/' . $survey->getUuid() . '/votes',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => ['happiness' => $happiness, 'comment' => $comment]
                ]
            );
            $this->fail('Expected a 409, got ' . $response->getStatusCode());
        } catch (BadResponseException $e) {
            $this->assertEquals(409, $e->getCode());
        }
    }

    /**
     * Get the morale chart for the team
     *
     * @param \Teams\Entity $team
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiateTeam')]
    public function getChart(\Teams\Entity $team): void
    {
        $response = $this->getHttp()->get("/views/teams/{$team->getId()}/chart?filename=just-be-happy.png");
        $this->assertEquals(200, $response->getStatusCode(), 'Wrongly HTTP error code expected');
        $this->assertEquals(
            'image/png',
            $response->getHeader('Content-Type')[0],
            'Wrongly Content-Type expected');
        $this->assertEquals(
            'inline; filename="just-be-happy.png"',
            $response->getHeader('Content-Disposition')[0],
            'Wrongly Content-Disposition expected');
    }

    /**
     * The chart's file name, cleaned: a quote adds no parameter to the header, a line break is no error
     *
     * @param \Teams\Entity $team
     */
    #[Test]
    #[Depends('initiateTeam')]
    public function getChartWithAnUnsafeFilename(\Teams\Entity $team): void
    {
        foreach (['a";x=y.png' => 'inline; filename="axy.png"', "a\nb.png" => 'inline; filename="a-b.png"'] as $filename => $expected) {
            $response = $this->getHttp()->get("/views/teams/{$team->getId()}/chart?filename=" . rawurlencode($filename), ['http_errors' => false]);
            $this->assertEquals(200, $response->getStatusCode(), $filename);
            $this->assertEquals($expected, $response->getHeaderLine('Content-Disposition'), $filename);
        }
    }

    /**
     * The team's morale page: its closed surveys' votes per score, average and comments, for the stacked bars
     *
     * @param \Teams\Entity $team
     */
    #[Test]
    #[Depends('initiateTeam')]
    public function getMorale(\Teams\Entity $team): void
    {
        $response = $this->getHttp()->get("/views/teams/{$team->getId()}/morale");
        $this->assertEquals(200, $response->getStatusCode());
        $html = (string) $response->getBody();

        $this->assertMatchesRegularExpression('#<script type="application/json" id="morale-data">(.+?)</script>#s', $html);
        preg_match('#<script type="application/json" id="morale-data">(.+?)</script>#s', $html, $data);
        $sprints = json_decode($data[1], true, 512, JSON_THROW_ON_ERROR);
        $sprint = end($sprints);

        //--- The valid votes (validVotesProvider()): 4, 0, 1, 5, 3, 2, 4, 3
        $this->assertSame([1, 1, 1, 2, 2, 1], $sprint['counts']);
        $this->assertSame(8, $sprint['total']);
        $this->assertSame(2.75, $sprint['average']);
        $this->assertContains([4, 'Très très content... pour un français ;)'], $sprint['comments']);
        //--- The voters' words: no tag in the page's data
        $this->assertStringNotContainsString('<', $data[1]);
    }

    /**
     * Get the comments for the team
     *
     * @param \Teams\Entity $team
     * s
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiateTeam')]
    public function getComments(\Teams\Entity $team): void
    {
        $response = $this->getHttp()->get("/views/teams/{$team->getId()}/comments");
        $this->assertEquals(200, $response->getStatusCode(), 'Wrongly HTTP error code expected');
        $this->assertEquals(
            'text/html; charset=UTF-8',
            $response->getHeader('Content-Type')[0],
            'Wrongly Content-Type expected');
        $html = (string) $response->getBody();
        $this->assertStringNotContainsString('You have no votes on this team', $html);

        //--- The survey: its comments as cards, by score; the comments escaped (the voters' words)
        $this->assertStringContainsString('class="box comments-survey"', $html);
        $this->assertStringContainsString('data-score="4"', $html);
        $this->assertStringContainsString('<p>Très très content... pour un français ;)</p>', $html);
        $this->assertLessThan(
            strpos($html, 'Damned not happy!'), strpos($html, 'Super duper happy!'), 'The happiest first'
        );
        $this->assertStringContainsString('class="comments-strip"', $html);
    }

    /**
     * Test PATCH /api/surveys/{survey_uuid}
     *
     * @param \Surveys\Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiateSurvey')]
    #[Depends('initiateTeam')]
    public function reOpenSurvey(\Surveys\Entity $survey, \Teams\Entity $team): void
    {
        $teamTest = new SurveyTest('reOpenSurvey');
        $teamTest->setUp();
        $teamTest->reOpenSurvey($survey, $team);
        $teamTest->tearDown();
    }

    /**
     * Delete Votes
     *
     * @param \Surveys\Entity $survey
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiateSurvey')]
    public function deleteVotes(\Surveys\Entity $survey): void
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot delete votes by Env settings');
        }

        $response = $this->getHttp()->delete('/api/teams/' . $survey->getTeamId() . '/surveys/' . $survey->getUuid() . '/votes');
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
    }

    /**
     * Finishing Votes testing by deleting a team
     *
     * @param \Surveys\Entity $survey
     * @param \Teams\Entity   $team
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiateSurvey')]
    #[Depends('initiateTeam')]
    public function finalizeSurvey(\Surveys\Entity $survey, \Teams\Entity $team): void
    {
        $teamTest = new SurveyTest('deleteSurvey');
        $teamTest->setUp();
        $teamTest->deleteSurvey($survey, $team);
        $teamTest->tearDown();
    }

    /**
     * Finishing Votes testing by deleting a team
     *
     * @param \Teams\Entity $team
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiateTeam')]
    public function finalizeTeam(\Teams\Entity $team): void
    {
        $teamTest = new TeamTest('deleteTeam');
        $teamTest->setUp();
        $teamTest->deleteTeam($team);
        $teamTest->tearDown();
    }

}
