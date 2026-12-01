<?php
/**
 * Class CleanupTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Exception\ClientException;
use Tests\Core\IntegrationTest;
use \Core\Env;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class CleanupTest
 *
 * @package Tests\IntegrationTests
 */
class CleanupTest extends IntegrationTest
{

    /** User Id to be used for the tests */
    protected ?int $userId = 1;

    /**
     * Get the UnitTest Team
     *
     * @return \Teams\Entity
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    public function getTeam(): \Teams\Entity
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot run the tests when the environment is PROD');
        }

        try {
            $response = $this->getHttp()->get('/api/teams',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                ]
            );
        } catch (ClientException $e) {
            $this->fail('Cannot get the teams: ' . $e->getMessage());
        }

        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            echo $response->getBody();
            $this->fail('Expected a valid JSON');
        }

        foreach ($json as $jsonTeam) {
            $team = new \Teams\Entity($jsonTeam);
            if ($team->getName() === TeamTest::getTeamName()) {
                $this->assertIsInt($team->getId(), 'Team ID should be an INT');
                return $team;
            }
        }

        $this->markTestSkipped("The Test team '" . TeamTest::getTeamName() . "' has already been deleted");
    }

    /**
     * Get the UnitTest Ownerships
     *
     * @param \Teams\Entity $team
     * @return \Ownership\Entities
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('getTeam')]
    public function getOwnership(\Teams\Entity $team): \Ownership\Entities
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot run the tests when the environment is PROD');
        }

        try {
            $response = $this->getHttp()->get('/api/teams/' . $team->getId() . '/ownership',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                ]
            );
        } catch (ClientException $e) {
            $this->fail('Cannot get the ownership: ' . $e->getMessage());
        }

        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            echo $response->getBody();
            $this->fail('Expected a valid JSON');
        }


        $ownerships = new \Ownership\Entities();
        foreach ($json as $jsonOwnership) {
            $ownership = new \Ownership\Entity($jsonOwnership);
            $ownerships->addEntity($ownership);
        }

        return $ownerships;
    }

    /**
     * Get the UnitTest Survey
     *
     * @param \Teams\Entity $team
     *
     * @return \Surveys\Entities
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('getTeam')]
    public function getSurveys(\Teams\Entity $team): \Surveys\Entities
    {
        try {
            $response = $this->getHttp()->get('/api/teams/' . $team->getId() . '/surveys',
                [
                    'headers' => ['Content-Type' => 'application/json']
                ]
            );
        } catch (ClientException $e) {
            $this->fail('Cannot get the surveys: ' . $e->getMessage());
        }

        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        $surveys = new \Surveys\Entities();
        $surveys->setEntities($json);

        return $surveys;
    }

    /**
     * Delete Votes
     *
     * @param \Surveys\Entities $surveys
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('getSurveys')]
    public function deleteVotes(\Surveys\Entities $surveys): void
    {
        if (count($surveys) === 0) {
            $this->markTestSkipped('There was no test surveys');
        }

        foreach ($surveys as $survey) {
            $response = $this->getHttp()->delete('/api/teams/' . $survey->getTeamId() . '/surveys/' . $survey->getUuid() . '/votes');
            $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
        }
    }

    /**
     * Delete Votes
     *
     * @param \Teams\Entity $team
     * @param \Surveys\Entities $surveys
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('getTeam')]
    #[Depends('getSurveys')]
    public function deleteSurveys(\Teams\Entity $team, \Surveys\Entities $surveys): void
    {
        if (count($surveys) === 0) {
            $this->markTestSkipped('There was no test surveys');
        }

        foreach ($surveys as $survey) {
            $teamTest = new SurveyTest($this->getName());
            $teamTest->setUp();
            $teamTest->deleteSurvey($survey, $team);
            $teamTest->tearDown();
        }
    }

    /**
     * Delete Ownerships
     *
     * @param \Teams\Entity $team
     * @param \Ownership\Entities $ownerships
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('getTeam')]
    #[Depends('getOwnership')]
    public function deleteOwnerships(\Teams\Entity $team, \Ownership\Entities $ownerships): void
    {
        if (count($ownerships) === 0) {
            $this->markTestSkipped('There was no test ownerships');
        }

        foreach ($ownerships as $ownership) {
            $teamTest = new TeamOwnershipTest('deleteOwnership');
            $teamTest->setUp();
            $teamTest->deleteOwnership($team, $ownership);
            $teamTest->tearDown();
        }
    }

    /**
     * Deleting the test team
     *
     * @param \Teams\Entity $team
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    #[Test]
    #[Depends('getTeam')]
    public function deleteTeam(\Teams\Entity $team): void
    {
        $teamTest = new TeamTest($this->getName());
        $teamTest->setUp();
        $teamTest->deleteTeam($team);
        $teamTest->tearDown();
    }

}
