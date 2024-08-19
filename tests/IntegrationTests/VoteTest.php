<?php
/**
 * Class VoteTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Core\Exception\Range;
use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Exception\BadResponseException;
use PHPUnit\Framework\TestCase;
use Tests\Core\IntegrationTest;
use \Core\Env;

/**
 * Class VoteTest
 *
 * @package Tests\IntegrationTests
 */
class VoteTest extends IntegrationTest
{

    /** @var int User Id to be used for the tests */
    protected $_userId = 1;

    /**
     * Initiate Surveys testing by creating a team
     *
     * @use \Tests\IntegrationTests\TeamTest::postTeam()
     *
     * @test
     *
     * @return \Teams\Entity
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     *
     * @todo How to use TeamTest::run('postTeam') and get the returned value?
     */
    public function initiateTeam(): \Teams\Entity
    {
        $teamTest = new TeamTest($this->getName());
        $teamTest->setUp();
        $team = $teamTest->postTeam();
        $teamTest->tearDown();

        $this->assertIsInt($team->getId());

        return $team;
    }

    /**
     * Initiate Surveys testing by creating a team
     *
     * @use \Tests\IntegrationTests\TeamTest::postTeam()
     *
     * @test
     * @depends initiateTeam
     *
     * @param \Teams\Entity $team
     *
     * @return \Surveys\Entity
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     *
     * @todo How to use TeamTest::run('postTeam') and get the returned value?
     */
    public function initiateSurvey($team): \Surveys\Entity
    {
        $teamTest = new SurveyTest($this->getName());
        $teamTest->setUp();
        $survey = $teamTest->postSurvey($team);
        $teamTest->tearDown();

        $this->assertIsInt($survey->getId());

        return $survey;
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
     * @test
     * @depends      initiateSurvey
     * @dataProvider validVotesProvider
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
    public function postValidVotes($happiness, $comment, $survey): \Votes\Entity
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
        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        try {
            $vote = new \Votes\Entity($json);
        } catch (\Exception $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasAttribute('vote_id', $vote);
        $this->assertIsInt($vote->getVoteId(), 'vote_id is supposed to be an INT');

        $this->assertObjectHasAttribute('survey_id', $vote);
        $this->assertEquals($survey->getSurveyId(), $vote->getSurveyId());

        $this->assertObjectHasAttribute('teammate_id', $vote);
        $this->assertNull($vote->getTeammateId(), 'teammate_id must be null as votes are anonymous');

        $this->assertObjectHasAttribute('happiness', $vote);
        $this->assertEquals($happiness, $vote->getHappiness());

        $this->assertObjectHasAttribute('comment', $vote);
        $this->assertEquals($comment, $vote->getComment());

        $this->assertObjectHasAttribute('undo_token', $vote);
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
        ];
    }

    /**
     * Serial invalid vote poster :)
     *
     * @test
     * @depends initiateSurvey
     * @dataProvider invalidVotesProvider
     *
     * @param int             $happiness Happiness (from invalidVotesProvider())
     * @param string          $comment   Comment (from invalidVotesProvider())
     * @param int             $errorCode HTTP Error Core (from invalidVotesProvider())
     * @param \Surveys\Entity $survey    Survey
     */
    public function postInvalidVotes($happiness, $comment, $errorCode, $survey): void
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
     *
     * @test
     */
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
     * @test
     *
     * @depends initiateTeam
     *
     * @param \Teams\Entity $team
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    public function getEmptyChart(\Teams\Entity $team): void
    {
        $response = $this->getHttp()->get("/views/teams/{$team->getId()}/chart?filename=just-be-happy.png");
        $this->assertEquals(200, $response->getStatusCode(), 'Wrongly HTTP error code expected');
        $this->assertEquals(
            'image/png',
            $response->getHeader('Content-Type')[0],
            'Wrongly Content-Type expected');
        $this->assertEquals(
            'inline; filename=" just-be-happy.png"',
            $response->getHeader('Content-Disposition')[0],
            'Wrongly Content-Disposition expected');
    }

    /**
     * Get no comments for the team (no closed survey)
     *
     * @test
     *
     * @depends initiateTeam
     *
     * @param \Teams\Entity $team
     * s
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    public function getNoComments(\Teams\Entity $team): void
    {
        $response = $this->getHttp()->get("/views/teams/{$team->getId()}/comments");
        $this->assertEquals(200, $response->getStatusCode(), 'Wrongly HTTP error code expected');
        $this->assertEquals(
            'text/html; charset=UTF-8',
            $response->getHeader('Content-Type')[0],
            'Wrongly Content-Type expected');
        $this->assertStringContainsString('You have no votes on this team', $response->getBody());
    }

    /**
     * Test PATCH /api/surveys/{survey_uuid}
     *
     * @test
     * @depends initiateSurvey
     * @depends initiateTeam
     *
     * @param \Surveys\Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    public function closeSurvey(\Surveys\Entity $survey, \Teams\Entity $team): void
    {
        $teamTest = new SurveyTest($this->getName());
        $teamTest->setUp();
        $teamTest->closeSurvey($survey, $team);
        $teamTest->tearDown();
    }

    /**
     * Serial valid vote poster... but on closed survey
     *
     * @test
     * @depends      initiateSurvey
     * @dataProvider validVotesProvider
     *
     * @param int $happiness Happiness (from invalidVotesProvider())
     * @param string $comment Comment (from invalidVotesProvider())
     * @param \Surveys\Entity $survey Survey
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    public function postValidVotesOnClosedSurvey($happiness, $comment, \Surveys\Entity $survey): void
    {
        try {
            $response = $this->getHttp()->post('/surveys/' . $survey->getUuid() . '/votes',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => ['happiness' => $happiness, 'comment' => $comment]
                ]
            );
            $this->fail('Expected a : ' . $response->getMessage());
        } catch (BadResponseException $e) {
            $this->assertEquals(409, $e->getCode());
        }
    }

    /**
     * Get the morale chart for the team
     *
     * @test
     *
     * @depends initiateTeam
     *
     * @param \Teams\Entity $team
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    public function getChart(\Teams\Entity $team): void
    {
        $response = $this->getHttp()->get("/views/teams/{$team->getId()}/chart?filename=just-be-happy.png");
        $this->assertEquals(200, $response->getStatusCode(), 'Wrongly HTTP error code expected');
        $this->assertEquals(
            'image/png',
            $response->getHeader('Content-Type')[0],
            'Wrongly Content-Type expected');
        $this->assertEquals(
            'inline; filename=" just-be-happy.png"',
            $response->getHeader('Content-Disposition')[0],
            'Wrongly Content-Disposition expected');
    }

    /**
     * Get the comments for the team
     *
     * @test
     *
     * @depends initiateTeam
     *
     * @param \Teams\Entity $team
     * s
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    public function getComments(\Teams\Entity $team): void
    {
        $response = $this->getHttp()->get("/views/teams/{$team->getId()}/comments");
        $this->assertEquals(200, $response->getStatusCode(), 'Wrongly HTTP error code expected');
        $this->assertEquals(
            'text/html; charset=UTF-8',
            $response->getHeader('Content-Type')[0],
            'Wrongly Content-Type expected');
        $this->assertStringNotContainsString('You have no votes on this team', $response->getBody());
    }

    /**
     * Test PATCH /api/surveys/{survey_uuid}
     *
     * @test
     * @depends initiateSurvey
     * @depends initiateTeam
     *
     * @param \Surveys\Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    public function reOpenSurvey(\Surveys\Entity $survey, \Teams\Entity $team): void
    {
        $teamTest = new SurveyTest($this->getName());
        $teamTest->setUp();
        $teamTest->reOpenSurvey($survey, $team);
        $teamTest->tearDown();
    }

    /**
     * Delete Votes
     *
     * @test
     * @depends initiateSurvey
     *
     * @param \Surveys\Entity $survey
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    public function deleteVotes($survey): void
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot delete votes by Env settings');
        }

        $response = $this->getHttp()->delete('/surveys/' . $survey->getUuid() . '/votes');
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
    }

    /**
     * Finishing Votes testing by deleting a team
     *
     * @test
     *
     * @depends initiateSurvey
     * @depends initiateTeam
     *
     * @param \Surveys\Entity $survey
     * @param \Teams\Entity   $team
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    public function finalizeSurvey($survey, $team): void
    {
        $teamTest = new SurveyTest($this->getName());
        $teamTest->setUp();
        $teamTest->deleteSurvey($survey, $team);
        $teamTest->tearDown();
    }

    /**
     * Finishing Votes testing by deleting a team
     *
     * @test
     *
     * @depends initiateTeam
     *
     * @param \Teams\Entity $team
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    public function finalizeTeam($team): void
    {
        $teamTest = new TeamTest($this->getName());
        $teamTest->setUp();
        $teamTest->deleteTeam($team);
        $teamTest->tearDown();
    }

}
