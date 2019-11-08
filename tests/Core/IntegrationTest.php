<?php
/**
 * Class IntegrationTest
 *
 * @package Tests\Core
 */

namespace Tests\Core;

use \GuzzleHttp\Client as HttpClient;
use \PHPUnit\Framework\TestCase;

/**
 * Class IntegrationTest
 *
 * @package Tests\Core
 */
abstract class IntegrationTest extends TestCase
{

    /** @var HttpClient Guzzle Http client */
    private $_http;

    /**
     * This method is called before each test
     */
    final public function setUp()
    {
        $this->_http = new HttpClient(['base_uri' => 'http://localhost/']);
    }

    /**
     * This method is called after each test
     */
    final public function tearDown()
    {
        $this->_http = null;
    }

    /**
     * Accessor on _http
     * @return HttpClient
     */
    final public function getHttp(): HttpClient
    {
        return $this->_http;
    }

}