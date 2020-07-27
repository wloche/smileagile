<?php
/**
 * Class ProtectedPagesTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Core\Env;
use Core\Exception\NotFound;
use Core\Exception\Range;
use Core\Exception\Runtime;
use Tests\Core\IntegrationTest;

/**
 * Class ProtectedPagesTest
 *
 * @package Tests\IntegrationTests
 */
class ProtectedPagesTest extends IntegrationTest
{

    /**
     * Private Pages Provider
     *
     * @return array
     */
    public function privatePagesProvider(): array
    {
        return [
            ['/views/teams'],
            ['/views/teams/add'],

            ['/views/organizations'],

            ['/views/users'],
        ];
    }

    /**
     * Check the Page/URI is NOT accessible
     *
     * @test
     * @dataProvider privatePagesProvider
     *
     * @param string $url URL to be tested from @see privatePagesProvider()
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function checkPageIsNotAccessible($url): void
    {
        $response = $this->getHttp()->request('GET', $url);

        $this->assertEquals(200, $response->getStatusCode());

        $contentType = $response->getHeaders()['Content-Type'][0];
        $this->assertEquals('text/html; charset=UTF-8', $contentType);

        //--- Checks 'Authentication' is requested
        $this->assertRegExp('/<title>.*' . Env::getName() . '.+' . 'Authentication.*<\/title>/i', $response->getBody());
    }

}