<?php
/**
 * Class SurveyTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Exception\BadResponseException;
use Surveys\Entity;
use Core\Exception\Range;
use Tests\Core\IntegrationTest;
use \Core\Env;

/**
 * Class SurveyTest
 *
 * @package Tests\IntegrationTests
 */
class SurveyTest extends IntegrationTest
{

    /** @var string Team name for tests */
    private $surveyName = 'UnitTest Survey';

    /** @var int User Id to be used for the tests */
    protected $_userId = 1;

    /**
     * Initiate Surveys testing by creating a team
     *
     * @test
     *
     * @uses \Tests\IntegrationTests\TeamTest::postTeam()
     *
     * @param \Teams\Entity $team
     *
     * @return \Teams\Entity
     *
     * @todo How to use TeamTest::run('postTeam') and get the returned value?
     */
    public function initiate(): \Teams\Entity
    {
        $teamTest = new TeamTest($this->getName());
        $teamTest->setUp();
        $team = $teamTest->postTeam();
        $teamTest->tearDown();

        $this->assertIsInt($team->getId());

        return $team;
    }

    /**
     * Test POST /api/teams/{team_id}/surveys
     *
     * @test
     *
     * @depends initiate
     *
     * @param \Teams\Entity $team
     *
     * @return Entity
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    public function postSurvey(\Teams\Entity $team): Entity
    {
        try {
            //# http://{{domain}}/teams/2/surveys?name=Sprint XX
            $response = $this->getHttp()->post('/api/teams/' . $team->getTeamId() . '/surveys',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => ['name' => $this->surveyName]
                ]
            );
        } catch (BadResponseException $e) {
            $this->fail('Cannot create a survey: ' . $e->getMessage());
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
            $survey = new Entity($json);
        } catch (\Exception $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasAttribute('survey_id', $survey);
        $this->assertIsInt($survey->getSurveyId(), 'survey_id is supposed to be an INT');

        $this->assertObjectHasAttribute('uuid', $survey);
        $this->assertNotEmpty($survey->getUuid());

        $this->assertObjectHasAttribute('name', $survey);
        $this->assertEquals($survey->getName(), $this->surveyName);

        $this->assertObjectHasAttribute('is_anonymous', $survey);
        $this->assertTrue($survey->getIsAnonymous());

        $this->assertObjectHasAttribute('is_closed', $survey);
        $this->assertFalse($survey->getIsClosed());

        $this->assertObjectHasAttribute('team_id', $survey);
        $this->assertEquals($survey->getTeamId(), $team->getTeamId());

        return $survey;
    }


    /**
     * Test GET /views/surveys/{survey_uuid}
     *
     * @test
     * @depends postSurvey
     * @depends initiate
     *
     * @param Entity $survey
     * @param \Teams\Entity $team
     *
     * @return Entity
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    public function getViewSurvey(Entity $survey, \Teams\Entity $team): Entity
    {
        try {
            $response = $this->getHttp()->get('views/surveys/' . $survey->getUuid() . '/votes');
            $this->assertEquals(200, $response->getStatusCode());
        } catch (BadResponseException $e) {
            $this->fail('Cannot open the survey page: ' . $e->getMessage());
        }

        return $survey;
    }

    /**
     * Test PATCH /api/surveys/{survey_uuid}
     *
     * @test
     * @depends postSurvey
     * @depends initiate
     *
     * @param Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    public function closeSurvey(Entity $survey, \Teams\Entity $team): void
    {
        try {
            $response = $this->getHttp()->patch('/api/teams/' . $team->getTeamId() . '/surveys/' . $survey->getUuid(),
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => [
                        [ 'op' => 'replace', 'path' => '/is_closed', 'value' => 1 ]
                    ]
                ]
            );
        } catch (BadResponseException $e) {
            $this->fail('Cannot update a survey: ' . $e->getMessage());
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
            $newSurvey = new Entity($json);
        } catch (\Exception $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasAttribute('is_closed', $newSurvey);
        $this->assertTrue($newSurvey->getIsClosed());

        //# Set it back for comparison purpose
        $newSurvey->setIsClosed(false);
        $this->assertEquals($survey, $newSurvey);
    }

    /**
     * Test PATCH /api/surveys/{survey_uuid}
     *
     * @test
     * @depends postSurvey
     * @depends initiate
     *
     * @param Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    public function reOpenSurvey(Entity $survey, \Teams\Entity $team): void
    {
        try {
            $response = $this->getHttp()->patch(
                '/api/teams/' . $team->getTeamId() . '/surveys/' . $survey->getUuid(),
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => [
                        [ 'op' => 'replace', 'path' => '/is_closed', 'value' => 0 ]
                    ]
                ]
            );
        } catch (BadResponseException $e) {
            $this->fail('Cannot update a survey: ' . $e->getMessage());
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
            $newSurvey = new Entity($json);
        } catch (\Exception $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasAttribute('is_closed', $newSurvey);
        $this->assertFalse($newSurvey->getIsClosed());
        $this->assertEquals($survey, $newSurvey);
    }

    /**
     * Test PATCH /api/surveys/{survey_uuid}, idem
     *
     * @test
     * @depends postSurvey
     * @depends initiate
     *
     * @param Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    public function noUpdateSurvey(Entity $survey, \Teams\Entity $team): void
    {
        try {
            $response = $this->getHttp()->patch(
                '/api/teams/' . $team->getTeamId() . '/surveys/' . $survey->getUuid(),
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => []
                ]
            );
        } catch (BadResponseException $e) {
            $this->fail('Cannot update a survey: ' . $e->getMessage());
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
            $newSurvey = new Entity($json);
        } catch (\Exception $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasAttribute('is_closed', $newSurvey);
        $this->assertEquals($survey, $newSurvey);
    }

    /**
     * Test PATCH /api/surveys/{survey_uuid}, nonexistent op
     *
     * @test
     * @depends postSurvey
     * @depends initiate
     *
     * @param Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    public function updateNonexistentOp(Entity $survey, \Teams\Entity $team): void
    {
        try {
            $this->getHttp()->patch(
                '/api/teams/' . $team->getTeamId() . '/surveys/' . $survey->getUuid(),
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => [
                        ['op' => 'repace', 'path' => '/is_closed', 'value' => 0]
                    ]
                ]
            );
            $this->fail('Expected GuzzleHttp\Exception\BadResponseException');
        } catch (BadResponseException $e) {
            $this->assertEquals(416, $e->getCode(), 'A Range should have been raised');
        }
    }

    /**
     * Test PATCH /api/surveys/{survey_uuid}, unsupported op
     *
     * @test
     * @depends postSurvey
     * @depends initiate
     *
     * @param Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    public function updateUnsupportedOp(Entity $survey, \Teams\Entity $team): void
    {
        try {
            $this->getHttp()->patch(
                '/api/teams/' . $team->getTeamId() . '/surveys/' . $survey->getUuid(),
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => [
                        ['op' => 'add', 'path' => '/is_closed', 'value' => 0]
                    ]
                ]
            );
            $this->fail('Expected GuzzleHttp\Exception\BadResponseException');
        } catch (BadResponseException $e) {
            $this->assertEquals(501, $e->getCode(), 'A Not Implemented should have been raised');
        }
    }

    /**
     * Test PATCH /api/surveys/{survey_uuid}, unsupported attribute
     *
     * @test
     * @depends postSurvey
     * @depends initiate
     *
     * @param Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    public function updateBadAttribute(Entity $survey, \Teams\Entity $team): void
    {
        try {
            $this->getHttp()->patch(
                '/api/teams/' . $team->getTeamId() . '/surveys/' . $survey->getUuid(),
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => [
                        ['op' => 'replace', 'path' => '/closed', 'value' => 0]
                    ]
                ]
            );
            $this->fail('Expected GuzzleHttp\Exception\BadResponseException');
        } catch (BadResponseException $e) {
            $this->assertEquals(501, $e->getCode(), 'A Not Implemented should have been raised');
        }
    }

    /**
     * Test DELETE /api/surveys/{survey_uuid}
     *
     * @use Env::isDev() to check whether the delete is authorized
     *
     * @test
     * @depends postSurvey
     * @depends initiate
     *
     * @param Entity $survey
     * @param \Teams\Entity $team
     *
     * @return Entity
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     *
     */
    public function deleteSurvey(Entity $survey, \Teams\Entity $team): Entity
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot delete surveys by Env settings');
        }
        $response = $this->getHttp()->delete('/api/teams/' . $team->getTeamId() . '/surveys/' . $survey->getUuid());
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());

        return $survey;
    }

    /**
     * Test DELETE /api/surveys/{survey_uuid}
     *
     * @use Env::isDev() to check whether the delete is authorized
     *
     * @test
     * @depends postSurvey
     * @depends initiate
     *
     * @param Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     *
     */
    public function reDeleteSurvey(Entity $survey, \Teams\Entity $team): void
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot delete surveys by Env settings');
        }

        try {
            $this->getHttp()->delete('/api/teams/' . $team->getTeamId() . '/surveys/' . $survey->getUuid());
            $this->fail('Expected GuzzleHttp\Exception\BadResponseException');
        } catch (BadResponseException $e) {
            $this->assertEquals(404, $e->getCode(), 'A Not Found should have been raised');
        }
    }

    /**
     * Finishing Surveys testing by deleting a team
     *
     * @test
     *
     * @depends initiate
     *
     * @param \Teams\Entity $team
     */
    public function finalize($team): void
    {
        $teamTest = new TeamTest($this->getName());
        $teamTest->setUp();
        $teamTest->deleteTeam($team);
        $teamTest->tearDown();
    }

}
