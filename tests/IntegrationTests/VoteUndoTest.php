<?php
/**
 * Class VoteUndoTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Exception\Range;
use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Exception\BadResponseException;
use Tests\Core\IntegrationTest;
use \Core\Env;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class VoteUndoTest
 *
 * @package Tests\IntegrationTests
 */
class VoteUndoTest extends IntegrationTest
{

    /** User Id to be used for the tests */
    protected ?int $_userId = 1;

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
     *
     * @todo How to use TeamTest::run('postTeam') and get the returned value?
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
     *
     * @todo How to use TeamTest::run('postTeam') and get the returned value?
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
     * POST a valid vote
     *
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
    public function postValidVote(\Surveys\Entity $survey): \Votes\Entity
    {
        list($happiness, $comment) = [4, 'POST: Super duper happy!'];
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

        return $vote;
    }


    /**
     * PUT (re-vote) a valid vote
     *
     * @param \Surveys\Entity $survey Survey
     * @param \Votes\Entity   $vote   Vote
     *
     * @return \Votes\Entity
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiateSurvey')]
    #[Depends('postValidVote')]
    public function undoPostValidVote(\Surveys\Entity $survey, \Votes\Entity $vote): \Votes\Entity
    {
        return $this->putVote($survey, $vote, [5, 'PUT: Incredibly super happy!']);
    }

    /**
     * PUT (re-vote) again a valid vote
     *
     * @param \Surveys\Entity $survey Survey
     * @param \Votes\Entity   $vote   Vote
     *
     * @return \Votes\Entity
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiateSurvey')]
    #[Depends('undoPostValidVote')]
    public function undoAgainPostValidVote(\Surveys\Entity $survey, \Votes\Entity $vote): \Votes\Entity
    {
        return $this->putVote($survey, $vote, [5, 'PUT 2: Incredibly super happy!']);
    }

    /**
     * PUT (re-vote) again a prior token
     *
     * @param \Surveys\Entity $survey Survey
     * @param \Votes\Entity   $vote  s Vote
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiateSurvey')]
    #[Depends('undoPostValidVote')]
    public function undoAgainPostUsedToken(\Surveys\Entity $survey, \Votes\Entity $vote): void
    {
        try {
            $this->putVote($survey, $vote, [5, 'PUT 2: Token no longer valid!']);
            $this->fail("Should not have been able to undo a vote based on used token");
        } catch (\Exception $e) {
            $this->assertEquals(416, $e->getCode());
        }
    }

    /**
     * A vote's body: its score and comment only, its other fields ignored: who votes (the votes are anonymous), its ID
     * and its undo token (the app's)
     *
     * @param \Surveys\Entity $survey Survey
     */
    #[Test]
    #[Depends('initiateSurvey')]
    public function postAndPutOnlyScoreAndComment(\Surveys\Entity $survey): void
    {
        $others = ['teammate_id' => 1, 'vote_id' => 1, 'undo_token' => str_repeat('a', 36)];
        $uri = '/surveys/' . $survey->getUuid() . '/votes';

        //--- POST
        $response = $this->getHttp()->post($uri, [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => ['happiness' => 3, 'comment' => 'POST: who votes, not sent'] + $others
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
        $vote = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertNull($vote['teammate_id'], 'teammate_id must be null as votes are anonymous');
        $this->assertNotEquals($others['vote_id'], $vote['vote_id']);
        $this->assertNotEquals($others['undo_token'], $vote['undo_token']);
        $this->assertSame(3, $vote['happiness']);

        //--- PUT
        $response = $this->getHttp()->put("$uri/{$vote['undo_token']}", [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => ['happiness' => 2, 'comment' => 'PUT: who votes, not sent'] + $others
        ]);
        $this->assertEquals(200, $response->getStatusCode());
        $reVote = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertNull($reVote['teammate_id'], 'teammate_id must be null as votes are anonymous');
        $this->assertNotEquals($others['undo_token'], $reVote['undo_token']);
        $this->assertNotEquals($vote['undo_token'], $reVote['undo_token']);
        $this->assertSame(2, $reVote['happiness']);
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
     * POST a valid vote
     *
     * @param \Surveys\Entity $survey Survey
     * @param \Votes\Entity $vote Vote
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiateSurvey')]
    #[Depends('undoAgainPostValidVote')]
    public function undoPostClosedSurvey(\Surveys\Entity $survey, \Votes\Entity $vote): void
    {
        //--- Refused: the test ends in the catch; accepted, it fails below (it returned the vote: a pass)
        try {
            $this->putVote($survey, $vote, [5, 'PUT Closed 2: too late to vote!']);
        } catch (\Exception $e) {
            $this->assertEquals(409, $e->getCode());
            return;
        }
        $this->fail("Should not be able to update a vote on a closed survey");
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
     * @param mixed           $happiness Happiness, any value sent (from invalidVotesProvider())
     * @param string          $comment   Comment (from invalidVotesProvider())
     * @param int             $errorCode HTTP Error Core (from invalidVotesProvider())
     * @param \Surveys\Entity $survey    Survey
     * @param \Votes\Entity   $vote      Vote
     */
    #[Test]
    #[Depends('initiateSurvey')]
    #[Depends('undoAgainPostValidVote')]
    #[DataProvider('invalidVotesProvider')]
    public function undoPostInvalidVotes(mixed $happiness, string $comment, int $errorCode, \Surveys\Entity $survey, \Votes\Entity $vote): void
    {
        try {
            $this->putVote($survey, $vote, [$happiness, $comment]);
            $this->fail("Should not be abl to update this invalid vote ['$happiness', '$comment']");
        } catch (\Exception $e) {
            $this->assertEquals($errorCode, $e->getCode(), 'Wrongly HTTP error code expected');
        }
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

        $response = $this->getHttp()->delete('/surveys/' . $survey->getUuid() . '/votes');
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

    /**
     * PUT a valid vote
     *
     * @param \Surveys\Entity $survey  Survey
     * @param \Votes\Entity   $vote    Vote
     * @param array           $content [$happiness, $comment]
     *
     * @return \Votes\Entity
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    private function putVote(\Surveys\Entity $survey, \Votes\Entity $vote, array $content): \Votes\Entity
    {
        list($happiness, $comment) = $content;
        $response = $this->getHttp()->put('/surveys/' . $survey->getUuid() . '/votes/' . $vote->getUndoToken(),
            [
                'headers' => ['Content-Type' => 'application/json'],
                'json' => ['happiness' => $happiness, 'comment' => $comment]
            ]
        );

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        try {
            $reVote = new \Votes\Entity($json);
        } catch (\Exception $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

//        $this->assertObjectHasProperty('vote_id', $reVote);
//        $this->assertIsInt($reVote->getVoteId(), 'vote_id is supposed to be an INT');
//        $this->assertEquals($vote->getVoteId(), $reVote->getVoteId());

        $this->assertObjectHasProperty('survey_id', $reVote);
        $this->assertEquals($survey->getSurveyId(), $reVote->getSurveyId());

        $this->assertObjectHasProperty('teammate_id', $reVote);
        $this->assertNull($reVote->getTeammateId(), 'teammate_id must be null as votes are anonymous');

        $this->assertObjectHasProperty('happiness', $reVote);
        $this->assertEquals($happiness, $reVote->getHappiness());

        $this->assertObjectHasProperty('comment', $reVote);
        $this->assertEquals($comment, $reVote->getComment());

        $this->assertObjectHasProperty('undo_token', $reVote);
        $this->assertNotEquals($vote->getUndoToken(), $reVote->getUndoToken());
        $this->assertMatchesRegularExpression('/[a-z0-9]{36}/', $reVote->getUndoToken());

        return $reVote;
    }


}
