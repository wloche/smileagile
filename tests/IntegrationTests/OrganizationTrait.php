<?php
/**
 * Trait OrganizationTrait
 *
 * Generic methods for Organizations
 */
declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Exception\Range;
use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Exception\ClientException;
use Organizations\Entity as OrganizationsEntity;

/**
 * Trait OrganizationTrait
 *
 * Generic methods for Organizations
 *
 * @package Tests\IntegrationTests
 */
trait OrganizationTrait
{

    /**
     * @param string $name
     * @return OrganizationsEntity
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     * @throws \Exception
     */
    private function postOneOrganization(string $name): OrganizationsEntity
    {
        try {
            $response = $this->getHttp()->post(
                '/api/organizations',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => [
                        'name' => $name,
                    ]
                ]
            );
        } catch (ClientException $e) {
            $this->fail('Cannot create a organization: ' . $e->getMessage());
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
            $organization = new OrganizationsEntity($json);
        } catch (Range $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasProperty('organization_id', $organization);
        $this->assertIsInt($organization->getId(), 'organization_id is supposed to be an INT');

        $this->assertObjectHasProperty('user_id', $organization);
        $this->assertEquals($this->_userId, $organization->getUserId());

        $this->assertObjectHasProperty('uuid', $organization);
        $this->assertNotEmpty($organization->getUuid());

        $this->assertObjectHasProperty('name', $organization);
        $this->assertEquals(self::getOrganizationName(), $organization->getName());

        return $organization;
    }

}