<?php
/**
 * Trait SettingTrait
 *
 * Generic methods for Settings
 */
declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Exception\NotFound;
use Core\Exception\Range;
use Core\Exception\Runtime;
use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Exception\ClientException;
use Organizations\Entity as OrganizationsEntity;
use Settings\Entities;
use Settings\Entity;
use Psr\Http\Message\ResponseInterface;

/**
 * Trait SettingTrait
 *
 * Generic methods for Settings
 *
 * @package Tests\IntegrationTests
 */
trait SettingTrait
{

    /**
     * Test POST /api/settings
     *
     * @param array $data
     *
     * @return Entity
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     * @throws ClientException An answer 4xx (the HTTP client's errors)
     */
    private function postOneSetting(array $data): Entity
    {
        $response = $this->getHttp()->post('/api/settings',
            [
                'headers' => ['Content-Type' => 'application/json'],
                'json' => $data
            ]
        );

        //--- Basic
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        try {
            $setting = new Entity($json);
        } catch (\Exception $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasProperty('setting_id', $setting);
        $this->assertIsInt($setting->getSettingId(), 'setting_id is supposed to be an INT');

        $this->assertObjectHasProperty('domain', $setting);
        $this->assertEquals($data['domain'], $setting->getDomain());

        $this->assertObjectHasProperty('key', $setting);
        $this->assertEquals($data['key'], $setting->getKey());

        $this->assertObjectHasProperty('value', $setting);
        $this->assertEquals($data['value'], $setting->getValue());

        return $setting;
    }

    /**
     * Test GET /api/settings/:id
     *
     * @param Entity $setting
     *
     * @throws Runtime
     */
    private function getSettingById(Entity $setting): void
    {
        $id = $setting->getId();
        $this->assertIsInt($id);

        $response = $this->getHttp()->get("/api/settings/$id");

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string)$response->getBody(), 'Expected a response body');

        $this->assertJsonResponse($setting, $response);
    }

    /**
     * Assert response == object
     * @param Entity $setting
     * @param ResponseInterface $response
     * @throws Runtime
     */
    private function assertJsonResponse(Entity $setting, ResponseInterface $response): void
    {
        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        $retSetting = new \Settings\Entity($json);
        $this->assertIsInt($retSetting->getId());
        if ($setting->getId()) {
            $this->assertEquals($setting->getId(), $retSetting->getId());
        }

        $this->assertObjectHasProperty('domain', $retSetting);
        $this->assertEquals($setting->getDomain(), $retSetting->getDomain());

        $this->assertObjectHasProperty('key', $retSetting);
        $this->assertEquals($setting->getKey(), $retSetting->getKey());

        $this->assertObjectHasProperty('value', $retSetting);
        $this->assertEquals($setting->getValue(), $retSetting->getValue());
    }

    /**
     * Test GET /api/settings/:domain/:key
     *
     * @param Entity $setting
     * @param bool   $assertValue
     *
     * @throws Runtime
     */
    private function getSettingByDomainAndKey(Entity $setting, bool $assertValue = true): void
    {
        $domain = $setting->getDomain();
        $this->assertIsString($domain);
        $key = $setting->getKey();
        $this->assertIsString($key);

        $response = $this->getHttp()->get("/api/settings/$domain/$key");

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        $retSetting = new \Settings\Entity($json);
        if ($setting->getId()) {
            $this->assertIsInt($retSetting->getId());
            $this->assertEquals($setting->getId(), $retSetting->getId());
        }

        $this->assertObjectHasProperty('domain', $retSetting);
        $this->assertIsString($retSetting->getDomain());
        $this->assertEquals($domain, $retSetting->getDomain());

        $this->assertObjectHasProperty('key', $retSetting);
        $this->assertIsString($retSetting->getKey());
        $this->assertEquals($key, $retSetting->getKey());

        $this->assertObjectHasProperty('value', $retSetting);
        $this->assertIsString($retSetting->getValue());
        if ($assertValue) {
            $this->assertEquals($setting->getValue(), $retSetting->getValue());
        }
    }

    /**
     * Test GET /api/settings/:domain
     *
     * @param Entity $setting
     *
     * @return Entities
     *
     * @throws Runtime
     */
    private function getSettingByDomain(Entity $setting): Entities
    {
        $domain = $setting->getDomain();
        $this->assertIsString($domain);

        $response = $this->getHttp()->get("/api/settings/$domain");

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        $this->assertIsArray($json);

        $settings = new Entities();
        foreach ($json as $data) {
            $entity = Entity::factory()->fromArray($data);

            $this->assertObjectHasProperty('domain', $entity);
            $this->assertIsString($entity->getDomain());
            $this->assertEquals($domain, $entity->getDomain());

            $settings->addEntity($entity);
        }

        return $settings;
    }

    /**
     * Test PUT /api/settings/:id
     *
     * @param Entity $setting
     *
     * @return Entity
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    private function putOneSetting(Entity $setting): Entity
    {
        $id = $setting->getId();
        $this->assertIsInt($id);

        $response = $this->getHttp()->put("/api/settings/$id",
            [
                'headers' => ['Content-Type' => 'application/json'],
                'json' => $setting->toArray()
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

        $this->getSettingById($setting);
        return $setting;
    }

    /**
     * Test PATCH /api/settings/:domain/:key
     *
     * @param Entity $setting
     *
     * @return Entity
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    private function patchOneSettingByDomainAndKey(Entity $setting): Entity
    {
        $domain = $setting->getDomain();
        $this->assertIsString($domain);
        $key = $setting->getKey();
        $this->assertIsString($key);
        $value = $setting->getValue();
        $this->assertIsString($value);

        $response = $this->getHttp()->patch("/api/settings/$domain/$key",
            [
                'headers' => ['Content-Type' => 'application/json'],
                'json' =>
                    [
                        [ "op" => "replace", "path" => "/value", "value" => (int) $value ]
                    ]
            ]
        );

        //--- Basic
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        $this->assertJsonResponse($setting, $response);
        return $setting;
    }

    /**
     * Delete a Setting
     *
     * @param Entity $setting
     *
     * @throws Runtime
     * @throws ClientException An answer 4xx (the HTTP client's errors)
     */
    private function deleteOneSetting(Entity $setting): void
    {
        $id = $setting->getId();
        $this->assertIsInt($id);

        $response = $this->getHttp()->delete("/api/settings/$id");

        //--- Basic
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
        $this->assertEmpty((string) $response->getBody());
    }

}