<?php
/**
 * Class VoteHappyPathTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use GuzzleHttp\Exception\BadResponseException;
use Tests\Core\IntegrationTest;
use \Core\Env;

/**
 * Class VoteHappyPathTest
 *
 * @package Tests\IntegrationTests
 */
class VoteHappyPathTest extends IntegrationTest
{

    /**
     * Initiate Surveys testing by creating a team
     *
     * @test
     *
     * @uses \Tests\IntegrationTests\TeamTest::postTeam()
     *
     * @return \Teams\Entity
     *
     * @todo How to use TeamTest::run('postTeam') and get the returned value?
     */
    public function initiateTeam(): \Teams\Entity
    {
        $teamTest = new TeamTest();
        $teamTest->setUp();
        $team = $teamTest->postTeam();
        $teamTest->tearDown();

        $this->assertIsInt($team->getId());

        return $team;
    }

    /**
     * Initiate Surveys testing by creating a team
     *
     * @test
     * @depends initiateTeam
     *
     * @uses \Tests\IntegrationTests\TeamTest::postTeam()
     *
     * @param \Teams\Entity $team
     *
     * @return \Surveys\Entity
     *
     * @todo How to use TeamTest::run('postTeam') and get the returned value?
     */
    public function initiateSurvey($team): \Surveys\Entity
    {
        $teamTest = new SurveyTest();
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
    public function votesProvider(): array
    {
        return [
            [4, 'Super duper happy!'],
            [0, 'Damned not happy!'],
            [1, 'Super unhappy!'],
            [5, 'Insanely happy!!!'],
            [3, 'So so happy!!!'],
            [2, 'So so unhappy!!!'],
            [4, 'Super duper happy (bis)!!!'],
        ];
    }

    /**
     * Serial vote poster :)
     *
     * @test
     * @depends initiateSurvey
     * @dataProvider votesProvider
     *
     * @param int $happiness Happiness (from votesProvider())
     * @param string $comment Comment (from votesProvider())
     * @param \Surveys\Entity $survey
     *
     * @return \Votes\Entity
     */
    public function postVotes($happiness, $comment, $survey): \Votes\Entity
    {
        try {
            //# http://{{domain}}/surveys/{{survey_uuid}}/votes?happiness=5&comment=Yahoo
            $response = $this->getHttp()->post('/surveys/' . $survey->getUuid() . '/votes',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'query' => ['happiness' => $happiness, 'comment' => $comment]
                ]
            );
        } catch (BadResponseException $e) {
            $this->fail('Cannot create a vote: ' . $e->getMessage());
        }

        //--- Basic
        $this->assertEquals(201, $response->getStatusCode());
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

        return $vote;
    }

    /**
     *
     * @test
     * @depends initiateSurvey
     *
     * @param \Surveys\Entity $survey
     */
    public function deleteVotes($survey): void
    {
        if (!Env::isDev()) {
            $this->markTestSkipped('Cannot delete votes by Env settings');
        }

        $response = $this->getHttp()->delete('/surveys/' . $survey->getUuid() . '/votes');
        $this->assertEquals(204, $response->getStatusCode());
    }

    /**
     * Finishing Votes testing by deleting a team
     *
     * @test
     *
     * @depends initiateSurvey
     *
     * @param \Surveys\Entity $survey
     */
    public function finalizeSurvey($survey): void
    {
        $teamTest = new SurveyTest();
        $teamTest->setUp();
        $teamTest->deleteSurvey($survey);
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
     */
    public function finalizeTeam($team): void
    {
        $teamTest = new TeamTest();
        $teamTest->setUp();
        $teamTest->deleteTeam($team);
        $teamTest->tearDown();
    }

}
