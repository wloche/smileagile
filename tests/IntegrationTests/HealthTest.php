<?php
/**
 * Class HealthTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use GuzzleHttp\Client as HttpClient;
use Tests\Core\IntegrationTest;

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
     * @test
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function getRoot(): void
    {
        $response = $this->getHttp()->request('GET', '/');

        $this->assertEquals(200, $response->getStatusCode());

        $contentType = $response->getHeaders()['Content-Type'][0];
        $this->assertEquals('text/html; charset=UTF-8', $contentType);

        $this->assertStringContainsStringIgnoringCase('<title>' . \Core\Env::getName() . '</title>', $response->getBody());
    }

    /**
     * Test GET /health
     *
     * @test
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function getHealth(): void
    {
        $response = $this->getHttp()->request('GET', '/health');

        $this->assertEquals(200, $response->getStatusCode());

        $contentType = $response->getHeaders()['Content-Type'][0];
        $this->assertEquals('application/json', $contentType);

        $body = @json_decode($response->getBody());
        $this->assertIsObject($body, 'Response should be a valid JSON');

        //--- app
        $this->assertObjectHasAttribute('app', $body, 'The attribute "app" is expected');
        $this->assertObjectHasAttribute('name', $body->app, 'The attribute "app.name" is expected');
        $this->assertEquals(\Core\Env::getName(), $body->app->name);
        $this->assertObjectHasAttribute('version', $body->app, 'The attribute "app.version" is expected');
        $this->assertEquals(\Core\Env::getVersion(), $body->app->version);
        $this->assertObjectHasAttribute('message', $body->app, 'The attribute "app.message" is expected');
        $this->assertObjectHasAttribute('success', $body->app, 'The attribute "app.success" is expected');
        $this->assertTrue($body->app->success, 'The attribute "app.success" should be true');

        //--- database
        $this->assertObjectHasAttribute('database', $body, 'The attribute "database" is expected');
        $this->assertObjectHasAttribute('message', $body->database, 'The attribute "database.message" is expected');
        $this->assertObjectHasAttribute('success', $body->database, 'The attribute "database.success" is expected');
        $this->assertTrue($body->database->success, 'The attribute "database.success" should be true');
        $this->assertObjectHasAttribute('version', $body->database, 'The attribute "database.version" is expected');
        $this->assertTrue(((int) ($body->database->version)) > 0, 'The attribute "database.version" must be an INT > 0');

        //--- environment
        $this->assertObjectHasAttribute('environment', $body, 'The attribute "environment" is expected');
        $this->assertObjectHasAttribute('type', $body->environment, 'The attribute "environment.type" is expected');
        $this->assertContains($body->environment->type, ['DEV', 'UAT', 'PROD'], 'The attribute "environment.type" is out of expected range');
        $this->assertObjectHasAttribute('up_time', $body->environment, 'The attribute "environment.up_time" is expected');
        $this->assertObjectHasAttribute('is_under_maintenance', $body->environment, 'The attribute "environment.up_time" is expected');
        $this->assertFalse((bool) $body->environment->is_under_maintenance, 'The attribute "environment.is_under_maintenance" should be false');
    }

}