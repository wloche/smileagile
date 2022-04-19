<?php
/**
 * Class SettingsTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Core\Exception\NotFound;
use Core\Exception\Runtime;
use GuzzleHttp\Exception\ClientException;
use Settings\Entity;
use \Core\Exception\Range;
use \Core\Env;
use Tests\Core\IntegrationTest;

/**
 * Class SettingsTests
 *
 * @package Tests\IntegrationTests
 */
class SettingsTest extends IntegrationTest
{
    /** @var int User Id to be used for the tests */
    protected $_userId = 1;

    /**
     * Test GET /api/settings
     *
     * @test
     * @return Entity
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function getSettings(): Entity
    {
        $response = $this->getHttp()->get('/api/settings');

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        /** @var Entity $item */
        foreach ($json as $item) {
            $setting = new \Settings\Entity($item);
            $this->assertIsInt($setting->getId());
            $this->assertObjectHasAttribute('domain', $setting);
            $this->assertIsString($setting->getDomain());
            $this->assertObjectHasAttribute('key', $setting);
            $this->assertIsString($setting->getKey());
            $this->assertObjectHasAttribute('value', $setting);
        }

        return $setting;
    }


    /**
     * Test GET /api/settings/:id
     *
     * @test
     * @depends getSettings
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function getOneSetting(Entity $setting): void
    {
        $id = $setting->getId();
        $this->assertIsInt($id);

        $response = $this->getHttp()->get("/api/settings/$id");

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        $setting = new \Settings\Entity($json);
        $this->assertIsInt($setting->getId());
        $this->assertEquals($id, $setting->getId());
        $this->assertObjectHasAttribute('domain', $setting);
        $this->assertIsString($setting->getDomain());
        $this->assertObjectHasAttribute('key', $setting);
        $this->assertIsString($setting->getKey());
        $this->assertObjectHasAttribute('value', $setting);
    }

    /**
     * Test GET /api/settings/:domain
     *
     * @test
     * @depends getSettings
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function getSettingsByDomain(Entity $setting): void
    {
        $domain = $setting->getDomain();
        $this->assertIsString($domain);

        $response = $this->getHttp()->get("/api/settings/$domain");

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        /** @var Entity $item */
        foreach ($json as $item) {
            $setting = new \Settings\Entity($item);
            $this->assertIsInt($setting->getId());
            $this->assertObjectHasAttribute('domain', $setting);
            $this->assertIsString($setting->getDomain());
            $this->assertEquals($domain, $setting->getDomain());
            $this->assertObjectHasAttribute('key', $setting);
            $this->assertIsString($setting->getKey());
            $this->assertObjectHasAttribute('value', $setting);
        }
    }

    /**
     * Test GET /api/settings/:domain/:key
     *
     * @test
     * @depends getSettings
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function getSettingsByDomainAndKey(Entity $setting): void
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
        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        /** @var Entity $item */
        foreach ($json as $item) {
            $setting = new \Settings\Entity($item);
            $this->assertIsInt($setting->getId());
            $this->assertObjectHasAttribute('domain', $setting);
            $this->assertIsString($setting->getDomain());
            $this->assertEquals($domain, $setting->getDomain());
            $this->assertObjectHasAttribute('key', $setting);
            $this->assertIsString($setting->getKey());
            $this->assertEquals($key, $setting->getKey());
            $this->assertObjectHasAttribute('value', $setting);
        }
    }

}