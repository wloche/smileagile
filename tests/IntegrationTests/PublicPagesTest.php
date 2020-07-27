<?php
/**
 * Class PublicPagesTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use GuzzleHttp\Client as HttpClient;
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
            ['/views/guest/signup'],
            ['/views/guest/auth'],
            ['/views/users/forgotten-password'],
        ];
    }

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
    public function checkRoot(): void
    {
        $response = $this->getHttp()->request('GET', '/');

        $this->assertEquals(200, $response->getStatusCode());

        $contentType = $response->getHeaders()['Content-Type'][0];
        $this->assertEquals('text/html; charset=UTF-8', $contentType);

        $this->assertStringContainsStringIgnoringCase('<title>' . \Core\Env::getName() . '</title>', $response->getBody());
    }


    /**
     * Test GET /
     *
     * @test
     * @dataProvider publicPagesProvider
     *
     * @param string $url URL to be tested from @see publicPagesProvider()
     */
    public function checkPublicPage($url): void
    {
        $response = $this->getHttp()->request('GET', $url);

        $this->assertEquals(200, $response->getStatusCode());

        $contentType = $response->getHeaders()['Content-Type'][0];
        $this->assertEquals('text/html; charset=UTF-8', $contentType);

        $this->assertStringContainsStringIgnoringCase('<title>' . \Core\Env::getName(), $response->getBody());
    }

}