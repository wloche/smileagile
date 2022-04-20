<?php
/**
 * Class SettingCrudTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Core\Exception\NotFound;
use Core\Exception\Runtime;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\ClientException;
use Settings\Entity;
use \Core\Exception\Range;
use Tests\Core\IntegrationTest;

/**
 * Class SettingCrudTest
 *
 * @todo POST TEST_2
 * @todo Test PUT
 *
 * @package Tests\IntegrationTests
 */
class SettingCrudTest extends IntegrationTest
{
    /** Generic methods for Settings */
    use SettingTrait;

    /** @var int User Id to be used for the tests */
    protected $_userId = 1;

    /** @var string Domain for created setting */
    private const TEST_DOMAIN = 'unit';
    /** @var string Key #1 for created setting */
    private const TEST_KEY_1 = 'test1';
    /** @var string Value #1 for created setting */
    private const TEST_VALUE_1 = "It's ON baby!";
    /** @var string Key #2 for created setting */
    private const TEST_KEY_2 = 'test2';
    /** @var string Value #2 for created setting */
    private const TEST_VALUE_2 = "It's STILL ON baby!";


    /**
     * Test GET /api/settings/{@link TEST_DOMAIN}
     *
     * Expected 200, []
     *
     * @test
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function getSettingsByEmptyDomain()
    {
        $response = $this->getHttp()->get('/api/settings/' . self::TEST_DOMAIN);

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        $this->assertEquals([], $json, "Empty list expected");
    }

    /**
     * Test GET /api/settings/{@link TEST_DOMAIN}/{@link TEST_KEY_1}
     *
     * Expected 404
     *
     * @test
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function getSettingsByEmptyDomainKey()
    {
        try {
            $response = $this->getHttp()->get('/api/settings/' . self::TEST_DOMAIN . '/' . self::TEST_KEY_1);
            $this->fail('Expected a 404 on GET "'/api/settings/' . self::TEST_DOMAIN . '/' . self::TEST_KEY_1"');
        } catch (ClientException $e) {
            $this->assertEquals(404, $e->getCode());
        }
    }

    /**
     * Test POST /api/settings [{@link TEST_DOMAIN}, {@link TEST_KEY_1}, {@link TEST_VALUE_1}]
     *
     * Expected 404
     *
     * @test
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function postSettingTest1(): Entity
    {
        try {
            return $this->postOneSetting(
                [
                    'domain' => self::TEST_DOMAIN,
                    'key'    => self::TEST_KEY_1,
                    'value'  => self::TEST_VALUE_1
                ]
            );
        } catch (BadResponseException $e) {
            $this->fail('Cannot create a setting: ' . $e->getMessage());
        }
    }
    /**
     * Test (again) POST /api/settings [{@link TEST_DOMAIN}, {@link TEST_KEY_1}, {@link TEST_VALUE_1}]
     *
     * Expected 404
     *
     * @test
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function rePostSettingTest1()
    {
        try {
            $this->postOneSetting(
                [
                    'domain' => self::TEST_DOMAIN,
                    'key'    => self::TEST_KEY_1,
                    'value'  => self::TEST_VALUE_1
                ]
            );
            $this->fail('Expected a 422 on POST "'/api/settings/' . self::TEST_DOMAIN . '/' . self::TEST_KEY_1"');
        } catch (ClientException $e) {
            $this->assertEquals(422, $e->getCode());
        }
    }

    /**
     * Test GET /api/settings/:id
     *
     * @test
     * @depends postSettingTest1
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function getOneSetting1(Entity $setting): void
    {
        $this->getSettingById($setting);
    }

    /**
     * Test GET /api/settings/:id
     *
     * @test
     * @depends postSettingTest1
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function getOneSettingByDomain(Entity $setting): void
    {
        $settings = $this->getSettingByDomain($setting);
        $this->assertCount(1, $settings);
        $this->assertEquals($setting, $settings->current());
    }

    /**
     * Test DELETE /api/settings/:id
     *
     * @test
     * @depends postSettingTest1
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function deleteSetting1(Entity $setting): void
    {
        $this->deleteOneSetting($setting);
    }

    /**
     * Test (again) DELETE /api/settings/:id
     *
     * @test
     * @depends postSettingTest1
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function reDeleteSetting1(Entity $setting): void
    {
        try {
            $this->deleteOneSetting($setting);
        } catch (ClientException $e) {
            $this->assertEquals(404, $e->getCode());
        }
    }

}