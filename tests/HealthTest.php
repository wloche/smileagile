<?php
/**
 * Class HealthTest
 *
 * @package IntegrationTests
 */

use GuzzleHttp\Client as HttpClient;

/**
 * Class HealthTest
 *
 * @package IntegrationTests
 */
class HealthTest extends PHPUnit\Framework\TestCase
{
    /** @var HttpClient Guzzle Http client */
    private $http;

    /**
     * This method is called before each test
     */
    public function setUp()
    {
        $this->http = new HttpClient(['base_uri' => 'http://localhost/']);
    }

    /**
     * This method is called after each test
     */
    public function tearDown()
    {
        $this->http = null;
    }

    /**
     * Test GET /
     *
     * @test
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function getRoot(): void
    {
        $response = $this->http->request('GET', '/');

        $this->assertEquals(200, $response->getStatusCode());

        $contentType = $response->getHeaders()['Content-Type'][0];
        $this->assertEquals('application/json', $contentType);

        $body = @json_decode($response->getBody());
        $this->assertIsObject($body, 'Response should be a valid JSON');

        $this->assertObjectHasAttribute('service_name', $body, 'The attribute "service_name" is expected');
    }

    /**
     * Test GET /health
     *
     * @test
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function getHealth(): void
    {
        $response = $this->http->request('GET', '/health');

        $this->assertEquals(200, $response->getStatusCode());

        $contentType = $response->getHeaders()['Content-Type'][0];
        $this->assertEquals('application/json', $contentType);

        $body = @json_decode($response->getBody());
        $this->assertIsObject($body, 'Response should be a valid JSON');

        //--- app
        $this->assertObjectHasAttribute('app', $body, 'The attribute "app" is expected');
        $this->assertObjectHasAttribute('name', $body->app, 'The attribute "app.name" is expected');
        $this->assertObjectHasAttribute('message', $body->app, 'The attribute "app.message" is expected');
        $this->assertObjectHasAttribute('success', $body->app, 'The attribute "app.success" is expected');
        $this->assertTrue($body->app->success, 'The attribute "app.success" is true');

        //--- database
        $this->assertObjectHasAttribute('database', $body, 'The attribute "database" is expected');
        $this->assertObjectHasAttribute('message', $body->database, 'The attribute "database.message" is expected');
        $this->assertObjectHasAttribute('success', $body->database, 'The attribute "database.success" is expected');
        $this->assertTrue($body->database->success, 'The attribute "database.success" is true');

        //--- environment
        $this->assertObjectHasAttribute('environment', $body, 'The attribute "environment" is expected');
        $this->assertObjectHasAttribute('is_dev', $body->environment, 'The attribute "environment.is_dev" is expected');
    }

}