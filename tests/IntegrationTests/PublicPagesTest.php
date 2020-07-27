<?php
/**
 * Class PublicPagesTest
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
 * Class PublicPagesTest
 *
 * @package Tests\IntegrationTests
 */
class PublicPagesTest extends IntegrationTest
{

    /**
     * Public Pages Provider
     *
     * @return array
     */
    public function publicPagesProvider(): array
    {
        return [
            ['/views/guest/documentation'],
            ['/views/guest/documentation/ScrumMaster-StepByStep'],
            ['/views/guest/changelog'],
            ['/views/guest/pricing'],
            ['/views/guest/about'],
            ['/views/guest/contact'],
            ['/views/guest/bugs'],

            ['/views/users/signup'],
            ['/views/users/auth'],
            ['/views/users/forgotten-password'],
        ];
    }

    /**
     * Test GET /
     *
     * @test
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function checkRoot(): void
    {
        $response = $this->getHttp()->request('GET', '/');

        $this->assertEquals(200, $response->getStatusCode());

        $contentType = $response->getHeaders()['Content-Type'][0];
        $this->assertEquals('text/html; charset=UTF-8', $contentType);

        $this->assertStringContainsStringIgnoringCase('<title>' . Env::getName() . '</title>', $response->getBody());
    }


    /**
     * Check the Page/URI is accessible
     *
     * @test
     * @dataProvider publicPagesProvider
     *
     * @param string $url URL to be tested from @see publicPagesProvider()
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function checkPageIsAccessible($url): void
    {
        $response = $this->getHttp()->request('GET', $url);

        $this->assertEquals(200, $response->getStatusCode());

        $contentType = $response->getHeaders()['Content-Type'][0];
        $this->assertEquals('text/html; charset=UTF-8', $contentType);

        //--- Checks the service name is in the title
        $this->assertRegExp('/<title>.*' . Env::getName() . '.*<\/title>/i', $response->getBody());
        //--- Checks the service name is NOT TWICE in the title
        $this->assertNotRegExp('/<title>.*' . Env::getName() . '.+' . Env::getName() . '.*<\/title>/i', $response->getBody());
    }

}