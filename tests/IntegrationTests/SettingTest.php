<?php
/**
 * Class SettingTest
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
 * Class SettingTest
 *
 * @package Tests\IntegrationTests
 */
class SettingTest extends IntegrationTest
{
    /** Generic methods for Settings */
    use SettingTrait;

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
        $this->getSettingById($setting);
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
        $settings = $this->getSettingByDomain($setting);
        $this->assertCount(1, $settings);
        $this->assertEquals($setting, $settings->current());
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
        $this->getSettingByDomainAndKey($setting);
    }

    /**
     * Test GET /api/settings/env/is_under_maintenance with no token => should work
     *
     * @test
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function getSettingsByEnvAndIsUnderMaintenance(): void
    {
        $this->unsetUserId();

        /** @var Entity $setting */
        $setting = (Entity::factory())
            ->setDomain('env')
            ->setKey('is_under_maintenance')
            ->setValue(0);

        $this->getSettingByDomainAndKey($setting);
        $this->resetUserId();
    }

    /**
     * Test GET /api/settings/database/version with no token => should NOT work
     *
     * @test
     *
     * @throws Range
     * @throws Runtime
     */
    public function getSettingsByDatabaseAndVersion(): void
    {
        $this->unsetUserId();

        /** @var Entity $setting */
        $setting = (Entity::factory())
            ->setDomain('database')
            ->setKey('version')
            ->setValue(0);

        try {
            $this->getSettingByDomainAndKey($setting);
            $this->fail('Expected a 401');
        } catch (ClientException $e) {
            $this->assertEquals(401, $e->getCode());
        }
        $this->resetUserId();
    }

    /**
     * Test PATCH /api/settings/env/is_under_maintenance with no token => should work
     *
     * @test
     *
     * @throws Range
     * @throws Runtime
     */
    public function updateSettingByEnvAndIsUnderMaintenance1(): void
    {
        $this->unsetUserId();

        /** @var Entity $setting */
        $setting = (Entity::factory())
            ->setDomain('env')
            ->setKey('is_under_maintenance')
            ->setValue(1);

        $this->patchOneSettingByDomainAndKey($setting);
        $this->resetUserId();
    }

    /**
     * Test PATCH /api/settings/env/is_under_maintenance with no token => should work
     *
     * @test
     *
     * @throws Range
     * @throws Runtime
     */
    public function updateSettingByEnvAndIsUnderMaintenance0(): void
    {
        $this->unsetUserId();

        /** @var Entity $setting */
        $setting = (Entity::factory())
            ->setDomain('env')
            ->setKey('is_under_maintenance')
            ->setValue(0);

        $this->patchOneSettingByDomainAndKey($setting);
        $this->resetUserId();
    }

}