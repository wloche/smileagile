<?php
/**
 * Class SettingTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Exception\NotFound;
use Core\Exception\Runtime;
use GuzzleHttp\Exception\ClientException;
use Settings\Entity;
use \Core\Exception\Range;
use \Core\Env;
use Tests\Core\IntegrationTest;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class SettingTest
 *
 * @package Tests\IntegrationTests
 */
class SettingTest extends IntegrationTest
{
    /** Generic methods for Settings */
    use SettingTrait;

    /** User Id to be used for the tests */
    protected ?int $_userId = 1;

    /**
     * Test GET /api/settings
     *
     * @return Entity
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    public function getSettings(): Entity
    {
        $response = $this->getHttp()->get('/api/settings');

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        //--- Each setting: the last one returned, for the tests depending on this one
        $this->assertNotEmpty($json, 'Expected settings');
        $setting = null;
        foreach ($json as $item) {
            $setting = new \Settings\Entity($item);
            $this->assertIsInt($setting->getId());
            $this->assertObjectHasProperty('domain', $setting);
            $this->assertIsString($setting->getDomain());
            $this->assertObjectHasProperty('key', $setting);
            $this->assertIsString($setting->getKey());
            $this->assertObjectHasProperty('value', $setting);
        }

        $this->assertInstanceOf(Entity::class, $setting);

        return $setting;
    }


    /**
     * Test GET /api/settings/:id
     *
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('getSettings')]
    public function getOneSetting(Entity $setting): void
    {
        $this->getSettingById($setting);
    }

    /**
     * Test GET /api/settings/:domain
     *
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('getSettings')]
    public function getSettingsByDomain(Entity $setting): void
    {
        $settings = $this->getSettingByDomain($setting);
        $this->assertCount(1, $settings);
        $this->assertEquals($setting, $settings->current());
    }

    /**
     * Test GET /api/settings/:domain/:key
     *
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('getSettings')]
    public function getSettingsByDomainAndKey(Entity $setting): void
    {
        $this->getSettingByDomainAndKey($setting);
    }

    /**
     * Test GET /api/settings/env/is_under_maintenance with no token => should work
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    public function getSettingsByEnvAndIsUnderMaintenance(): void
    {
        $this->unsetUserId();

        /** @var Entity $setting */
        $setting = (Entity::factory())
            ->setDomain('env')
            ->setKey('is_under_maintenance')
            ->setValue('0');

        $this->getSettingByDomainAndKey($setting);
        $this->resetUserId();
    }

    /**
     * Test GET /api/settings/database/version with no token => should work
     *
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    public function getSettingsByDatabaseAndVersion(): void
    {
        $this->unsetUserId();

        /** @var Entity $setting */
        $setting = (Entity::factory())
            ->setDomain('database')
            ->setKey('version')
            ->setValue('0');
        $this->getSettingByDomainAndKey($setting, false);
        $this->resetUserId();
    }

    /**
     * Test PATCH /api/settings/env/is_under_maintenance with no token => should work
     *
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    public function updateSettingByEnvAndIsUnderMaintenance1(): void
    {
        $this->unsetUserId();

        /** @var Entity $setting */
        $setting = (Entity::factory())
            ->setDomain('env')
            ->setKey('is_under_maintenance')
            ->setValue('1');

        $this->patchOneSettingByDomainAndKey($setting);
        $this->resetUserId();
    }

    /**
     * Test PATCH /api/settings/env/is_under_maintenance with no token => should work
     *
     * @throws Range
     * @throws Runtime
     */
    #[Test]
    public function updateSettingByEnvAndIsUnderMaintenance0(): void
    {
        $this->unsetUserId();

        /** @var Entity $setting */
        $setting = (Entity::factory())
            ->setDomain('env')
            ->setKey('is_under_maintenance')
            ->setValue('0');

        $this->patchOneSettingByDomainAndKey($setting);
        $this->resetUserId();
    }

}