<?php
/**
 * Class SettingCrudTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Exception\NotFound;
use Core\Exception\Runtime;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\ClientException;
use Settings\Entity;
use \Core\Exception\Range;
use Tests\Core\IntegrationTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class SettingCrudTest
 *
 * @package Tests\IntegrationTests
 */
class SettingCrudTest extends IntegrationTest
{
    /** Generic methods for Settings */
    use SettingTrait;

    /** User Id to be used for the tests */
    protected ?int $_userId = 1;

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
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    public function getSettingsByEmptyDomain(): void
    {
        $response = $this->getHttp()->get('/api/settings/' . self::TEST_DOMAIN);

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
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
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    public function getSettingsByEmptyDomainKey(): void
    {
        try {
            $response = $this->getHttp()->get('/api/settings/' . self::TEST_DOMAIN . '/' . self::TEST_KEY_1);
            $this->fail('Expected a 404 on GET "/api/settings/' . self::TEST_DOMAIN . '/' . self::TEST_KEY_1 . '"');
        } catch (ClientException $e) {
            $this->assertEquals(404, $e->getCode());
        }
    }

    /**
     * Test POST /api/settings [{@link TEST_DOMAIN}, {@link TEST_KEY_1}, {@link TEST_VALUE_1}]
     *
     * Expected 404
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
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
     * Settings without a domain or a key, or a value not a text, a number nor a boolean: refused as invalid
     *
     * @return array
     */
    public static function invalidSettingsProvider(): array
    {
        return [
            'no domain'     => [['key' => self::TEST_KEY_2, 'value' => self::TEST_VALUE_2]],
            'no key'        => [['domain' => self::TEST_DOMAIN, 'value' => self::TEST_VALUE_2]],
            'a list key'    => [['domain' => self::TEST_DOMAIN, 'key' => [self::TEST_KEY_2], 'value' => self::TEST_VALUE_2]],
            'a list value'  => [['domain' => self::TEST_DOMAIN, 'key' => self::TEST_KEY_2, 'value' => [self::TEST_VALUE_2]]],
        ];
    }

    /**
     * Test POST /api/settings, invalid: nothing created
     *
     * @param array $body The request's body (from invalidSettingsProvider())
     */
    #[Test]
    #[DataProvider('invalidSettingsProvider')]
    public function postInvalidSetting(array $body): void
    {
        $response = $this->getHttp()->post('/api/settings', [
            'headers' => ['Content-Type' => 'application/json'],
            'http_errors' => false,
            'json' => $body,
        ]);
        $this->assertEquals(416, $response->getStatusCode());
    }

    /**
     * Test (again) POST /api/settings [{@link TEST_DOMAIN}, {@link TEST_KEY_1}, {@link TEST_VALUE_1}]
     *
     * Expected 404
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    public function rePostSettingTest1(): void
    {
        try {
            $this->postOneSetting(
                [
                    'domain' => self::TEST_DOMAIN,
                    'key'    => self::TEST_KEY_1,
                    'value'  => self::TEST_VALUE_1
                ]
            );
            $this->fail('Expected a 422 on POST "/api/settings/' . self::TEST_DOMAIN . '/' . self::TEST_KEY_1 . '"');
        } catch (ClientException $e) {
            $this->assertEquals(422, $e->getCode());
        }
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
    #[Depends('postSettingTest1')]
    public function getOneSetting1(Entity $setting): void
    {
        $this->getSettingById($setting);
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
    #[Depends('postSettingTest1')]
    public function getOneSettingByDomain(Entity $setting): void
    {
        $settings = $this->getSettingByDomain($setting);
        $this->assertCount(1, $settings);
        $this->assertEquals($setting, $settings->current());
    }

    /**
     * Test POST /api/settings [{@link TEST_DOMAIN}, {@link TEST_KEY_2}, {@link TEST_VALUE_2}]
     *
     * Expected 404
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    public function postSettingTest2(): Entity
    {
        try {
            return $this->postOneSetting(
                [
                    'domain' => self::TEST_DOMAIN,
                    'key'    => self::TEST_KEY_2,
                    'value'  => self::TEST_VALUE_2
                ]
            );
        } catch (BadResponseException $e) {
            $this->fail('Cannot create a setting: ' . $e->getMessage());
        }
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
    #[Depends('postSettingTest2')]
    public function getOneSetting2(Entity $setting): void
    {
        $this->getSettingById($setting);
    }


    /**
     * Test GET /api/settings/:id
     *
     * @param Entity $setting1
     * @param Entity $setting2
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postSettingTest1')]
    #[Depends('postSettingTest2')]
    public function getTwoSettingByDomain(Entity $setting1, Entity $setting2): void
    {
        $settings = $this->getSettingByDomain($setting1);
        $this->assertCount(2, $settings);
        $this->assertEquals($setting1, $settings->current());
        $settings->next();
        $this->assertEquals($setting2, $settings->current());
    }

    /**
     * Test PUT /api/settings/:id
     *
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postSettingTest1')]
    public function updateSetting1(Entity $setting): void
    {
        $setting = clone $setting;
        $setting->setValue('Does-it work?');
        $this->putOneSetting($setting);
    }

    /**
     * Test PUT /api/settings/:id
     *
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postSettingTest1')]
    public function updateSetting1NokId(Entity $setting): void
    {
        try {
            $setting = clone $setting;
            $setting->setSettingId($setting->getSettingId() + 10);
            $this->putOneSetting($setting);
            $this->fail('404 expected');
        } catch (ClientException $e) {
            $this->assertEquals(404, $e->getCode());
        }
    }

    /**
     * Test PUT /api/settings/:id
     *
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postSettingTest1')]
    public function updateSetting1NokDomain(Entity $setting): void
    {
        try {
            $setting = clone $setting;
            $setting->setDomain('NEW Domain is not allowed');
            $this->putOneSetting($setting);
            $this->fail('422 expected');
        } catch (ClientException $e) {
            $this->assertEquals(422, $e->getCode());
        }
    }
    /**
     * Test PUT /api/settings/:id
     *
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postSettingTest1')]
    public function updateSetting1NokKey(Entity $setting): void
    {
        try {
            $setting = clone $setting;
            $setting->setKey('NEW Key is not allowed');
            $this->putOneSetting($setting);
            $this->fail('422 expected');
        } catch (ClientException $e) {
            $this->assertEquals(422, $e->getCode());
        }
    }

    /**
     * Test DELETE /api/settings/:id
     *
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postSettingTest1')]
    public function deleteSetting1(Entity $setting): void
    {
        $this->deleteOneSetting($setting);
    }

    /**
     * Test DELETE /api/settings/:id
     *
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postSettingTest2')]
    public function deleteSetting2(Entity $setting): void
    {
        $this->deleteOneSetting($setting);
    }

    /**
     * Test (again) DELETE /api/settings/:id
     *
     * @param Entity $setting
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postSettingTest1')]
    public function reDeleteSetting1(Entity $setting): void
    {
        try {
            $this->deleteOneSetting($setting);
        } catch (ClientException $e) {
            $this->assertEquals(404, $e->getCode());
        }
    }

}