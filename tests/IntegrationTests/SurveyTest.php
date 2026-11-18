<?php
/**
 * Class SurveyTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Exception\BadResponseException;
use Surveys\Entity;
use Core\Exception\Range;
use Tests\Core\IntegrationTest;
use \Core\Env;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class SurveyTest
 *
 * @package Tests\IntegrationTests
 */
class SurveyTest extends IntegrationTest
{

    /** @var string Team name for tests */
    private string $surveyName = 'UnitTest Survey';

    /** User Id to be used for the tests */
    protected ?int $_userId = 1;

    /**
     * Initiate Surveys testing by creating a team
     *
     * @uses \Tests\IntegrationTests\TeamTest::postTeam()
     *
     * @return \Teams\Entity
     *
     * @todo How to use TeamTest::run('postTeam') and get the returned value?
     */
    #[Test]
    public function initiate(): \Teams\Entity
    {
        $teamTest = new TeamTest('postTeam');
        $teamTest->setUp();
        $team = $teamTest->postTeam();
        $teamTest->tearDown();

        $this->assertIsInt($team->getId());

        return $team;
    }

    /**
     * Test POST /api/teams/{team_id}/surveys
     *
     * @param \Teams\Entity $team
     *
     * @return Entity
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('initiate')]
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
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        try {
            $survey = new Entity($json);
        } catch (\Exception $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasProperty('survey_id', $survey);
        $this->assertIsInt($survey->getSurveyId(), 'survey_id is supposed to be an INT');

        $this->assertObjectHasProperty('uuid', $survey);
        $this->assertNotEmpty($survey->getUuid());

        $this->assertObjectHasProperty('name', $survey);
        $this->assertEquals($survey->getName(), $this->surveyName);

        $this->assertObjectHasProperty('is_anonymous', $survey);
        $this->assertTrue($survey->getIsAnonymous());

        $this->assertObjectHasProperty('is_closed', $survey);
        $this->assertFalse($survey->getIsClosed());

        $this->assertObjectHasProperty('team_id', $survey);
        $this->assertEquals($survey->getTeamId(), $team->getTeamId());

        return $survey;
    }


    /**
     * Test GET /views/surveys/{survey_uuid}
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
    #[Test]
    #[Depends('postSurvey')]
    #[Depends('initiate')]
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
     * @param Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('postSurvey')]
    #[Depends('initiate')]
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
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        try {
            $newSurvey = new Entity($json);
        } catch (\Exception $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasProperty('is_closed', $newSurvey);
        $this->assertTrue($newSurvey->getIsClosed());

        //# Set it back for comparison purpose
        $newSurvey->setIsClosed(false);
        $this->assertEquals($survey, $newSurvey);
    }

    /**
     * Test PATCH /api/surveys/{survey_uuid}
     *
     * @param Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('postSurvey')]
    #[Depends('initiate')]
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
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        try {
            $newSurvey = new Entity($json);
        } catch (\Exception $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasProperty('is_closed', $newSurvey);
        $this->assertFalse($newSurvey->getIsClosed());
        $this->assertEquals($survey, $newSurvey);
    }

    /**
     * Test PATCH /api/surveys/{survey_uuid}, idem
     *
     * @param Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('postSurvey')]
    #[Depends('initiate')]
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
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        try {
            $newSurvey = new Entity($json);
        } catch (\Exception $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasProperty('is_closed', $newSurvey);
        $this->assertEquals($survey, $newSurvey);
    }

    /**
     * Test PATCH /api/surveys/{survey_uuid}, nonexistent op
     *
     * @param Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('postSurvey')]
    #[Depends('initiate')]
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
     * @param Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('postSurvey')]
    #[Depends('initiate')]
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
     * @param Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('postSurvey')]
    #[Depends('initiate')]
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
     * Surveys without a name, or a name not a text: refused as invalid
     *
     * @return array
     */
    public static function invalidNamesProvider(): array
    {
        return [
            'no name'     => [[]],
            'a null name' => [['name' => null]],
            'a list'      => [['name' => ['Sprint', '42']]],
        ];
    }

    /**
     * Test POST /api/teams/{team_id}/surveys, without a valid name
     *
     * @param array         $body The request's body (from invalidNamesProvider())
     * @param \Teams\Entity $team
     */
    #[Test]
    #[Depends('initiate')]
    #[DataProvider('invalidNamesProvider')]
    public function postSurveyWithoutName(array $body, \Teams\Entity $team): void
    {
        try {
            $this->getHttp()->post('/api/teams/' . $team->getTeamId() . '/surveys', [
                'headers' => ['Content-Type' => 'application/json'],
                'json' => $body
            ]);
            $this->fail('Expected GuzzleHttp\Exception\BadResponseException');
        } catch (BadResponseException $e) {
            $this->assertEquals(416, $e->getCode(), 'A Range should have been raised');
        }
    }

    /**
     * Test POST /api/teams/{team_id}/surveys: its ID and UUID (the voting link) the app's, not the request's
     *
     * @param \Teams\Entity $team
     */
    #[Test]
    #[Depends('initiate')]
    public function postSurveyOnlyItsFields(\Teams\Entity $team): void
    {
        $sent = ['survey_id' => 999999, 'uuid' => str_repeat('a', 36)];
        $response = $this->getHttp()->post('/api/teams/' . $team->getTeamId() . '/surveys', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => ['name' => $this->surveyName . ' (fields)'] + $sent
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
        $survey = new Entity(json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR));

        try {
            $this->assertNotEquals($sent['survey_id'], $survey->getSurveyId());
            $this->assertNotEquals($sent['uuid'], $survey->getUuid());
            $this->assertMatchesRegularExpression('/^[a-f0-9]{36}$/', $survey->getUuid());
        } finally {
            //--- Deleted even on a failure: the team's deletion (finalize()) needs it empty
            $response = $this->getHttp()->delete('/api/teams/' . $team->getTeamId() . '/surveys/' . $survey->getUuid());
            $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
        }
    }

    /**
     * Test PATCH /api/surveys/{survey_uuid}, a value not a text, a number nor a boolean
     *
     * @param Entity $survey
     * @param \Teams\Entity $team
     */
    #[Test]
    #[Depends('postSurvey')]
    #[Depends('initiate')]
    public function updateNameNotAText(Entity $survey, \Teams\Entity $team): void
    {
        try {
            $this->getHttp()->patch(
                '/api/teams/' . $team->getTeamId() . '/surveys/' . $survey->getUuid(),
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => [
                        ['op' => 'replace', 'path' => '/name', 'value' => ['Sprint', '42']]
                    ]
                ]
            );
            $this->fail('Expected GuzzleHttp\Exception\BadResponseException');
        } catch (BadResponseException $e) {
            $this->assertEquals(416, $e->getCode(), 'A Range should have been raised');
        }
    }

    /**
     * Test GET /api/teams/{team_id}/surveys, a limit not positive
     *
     * @param \Teams\Entity $team
     */
    #[Test]
    #[Depends('initiate')]
    public function getSurveysNegativeLimit(\Teams\Entity $team): void
    {
        try {
            $this->getHttp()->get('/api/teams/' . $team->getTeamId() . '/surveys?limit=-1');
            $this->fail('Expected GuzzleHttp\Exception\BadResponseException');
        } catch (BadResponseException $e) {
            $this->assertEquals(416, $e->getCode(), 'A Range should have been raised');
        }
    }

    /**
     * Test DELETE /api/surveys/{survey_uuid}
     *
     * @uses Env::isDev() to check whether the delete is authorized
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
    #[Test]
    #[Depends('postSurvey')]
    #[Depends('initiate')]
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
     * @uses Env::isDev() to check whether the delete is authorized
     *
     * @param Entity $survey
     * @param \Teams\Entity $team
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('postSurvey')]
    #[Depends('initiate')]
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
     * @param \Teams\Entity $team
     */
    #[Test]
    #[Depends('initiate')]
    public function finalize(\Teams\Entity $team): void
    {
        $teamTest = new TeamTest('deleteTeam');
        $teamTest->setUp();
        $teamTest->deleteTeam($team);
        $teamTest->tearDown();
    }

}
