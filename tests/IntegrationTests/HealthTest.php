<?php
/**
 * Class HealthTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use GuzzleHttp\Client as HttpClient;
use Tests\Core\IntegrationTest;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class HealthTest
 *
 * @package Tests\IntegrationTests
 */
class HealthTest extends IntegrationTest
{

    /**
     * Test GET /
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    #[Test]
    public function getRoot(): void
    {
        $response = $this->getHttp()->request('GET', '/');

        $this->assertEquals(200, $response->getStatusCode());

        $contentType = $response->getHeaders()['Content-Type'][0];
        $this->assertEquals('text/html; charset=UTF-8', $contentType);

        //--- The home's title: the brand, then the headline
        $this->assertStringContainsStringIgnoringCase('<title>' . \Core\Env::getName() . ': ', (string) $response->getBody());
    }

    /**
     * Test GET /health
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    #[Test]
    public function getHealth(): void
    {
        $response = $this->getHttp()->request('GET', '/health');

        $this->assertEquals(200, $response->getStatusCode());

        $contentType = $response->getHeaders()['Content-Type'][0];
        $this->assertEquals('application/json', $contentType);

        $body = @json_decode((string) $response->getBody());
        $this->assertIsObject($body, 'Response should be a valid JSON');

        //--- app
        $this->assertObjectHasProperty('app', $body, 'The attribute "app" is expected');
        $this->assertObjectHasProperty('name', $body->app, 'The attribute "app.name" is expected');
        $this->assertEquals(\Core\Env::getName(), $body->app->name);
        $this->assertObjectHasProperty('version', $body->app, 'The attribute "app.version" is expected');
        $this->assertEquals(\Core\Env::getVersion(), $body->app->version);
        $this->assertObjectHasProperty('message', $body->app, 'The attribute "app.message" is expected');
        $this->assertObjectHasProperty('success', $body->app, 'The attribute "app.success" is expected');
        $this->assertTrue($body->app->success, 'The attribute "app.success" should be true');

        //--- database
        $this->assertObjectHasProperty('database', $body, 'The attribute "database" is expected');
        $this->assertObjectHasProperty('message', $body->database, 'The attribute "database.message" is expected');
        $this->assertObjectHasProperty('success', $body->database, 'The attribute "database.success" is expected');
        $this->assertTrue($body->database->success, 'The attribute "database.success" should be true');
        $this->assertObjectHasProperty('version', $body->database, 'The attribute "database.version" is expected');
        $this->assertTrue(((int) ($body->database->version)) > 0, 'The attribute "database.version" must be an INT > 0');

        //--- environment
        $this->assertObjectHasProperty('environment', $body, 'The attribute "environment" is expected');
        $this->assertObjectHasProperty('type', $body->environment, 'The attribute "environment.type" is expected');
        $this->assertContains($body->environment->type, ['DEV', 'UAT', 'PROD'], 'The attribute "environment.type" is out of expected range');
        $this->assertObjectHasProperty('up_time', $body->environment, 'The attribute "environment.up_time" is expected');
        $this->assertObjectHasProperty('is_under_maintenance', $body->environment, 'The attribute "environment.up_time" is expected');
        $this->assertFalse((bool) $body->environment->is_under_maintenance, 'The attribute "environment.is_under_maintenance" should be false');
    }

}