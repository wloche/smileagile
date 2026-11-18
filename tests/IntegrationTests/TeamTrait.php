<?php
/**
 * Trait TeamTrait
 *
 * Generic methods for Teams
 */
declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Exception\Range;
use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Exception\ClientException;
use Teams\Entity as TeamsEntity;

/**
 * Trait TeamTrait
 *
 * Generic methods for Teams
 *
 * @package Tests\IntegrationTests
 */
trait TeamTrait
{

    /**
     * @param string $name
     * @return TeamsEntity
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     */
    private function postOneTeam(string $name): TeamsEntity
    {
        try {
            $response = $this->getHttp()->post(
                '/api/teams',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => ['name' => $name]
                ]
            );
        } catch (ClientException $e) {
            $this->fail('Cannot create a team: ' . $e->getMessage());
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
            $team = new TeamsEntity($json);
        } catch (Range $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasProperty('team_id', $team);
        $this->assertIsInt($team->getId(), 'team_id is supposed to be an INT');

        $this->assertObjectNotHasProperty('user_id', $team);

        $this->assertObjectHasProperty('uuid', $team);
        $this->assertNotEmpty($team->getUuid());

        $this->assertObjectHasProperty('name', $team);
        $this->assertEquals(self::getTeamName(), $team->getName());

        return $team;
    }

}