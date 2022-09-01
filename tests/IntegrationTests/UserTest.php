<?php
/**
 * Class UserTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use GuzzleHttp\Exception\BadResponseException;
use Tests\Core\IntegrationTest;

/**
 * Class UserTest
 *
 * @uses CheckPagesAreAccessibleTrait::checkPageIsAccessible()
 *
 * @package Tests\IntegrationTests
 */
class UserTest extends IntegrationTest
{
    /** Generic Check Pages Are Accessible test */
    use CheckPagesAreAccessibleTrait;

    /** @var int User Id to be used for the tests */
    protected $_userId = 1;

    /** @var string[][] Accessible Pages */
    private const ACCESSIBLE_PAGES_PROVIDER = [
        ['/views/users', true],        // Protected page
        ['/views/users', false, true], // Should pass with current user_id
    ];

    /**
     * patch theme provider
     *
     * @return array
     */
    public function patchThemeProvider(): array
    {
        return [
            ['replace', '/theme', 'dark', 204],          // valid theme
            ['replace', '/theme', 'light', 204],         // valid theme
            ['replace', '/theme', '', 204],              // removing user's choice
            ['replace', 'theme', '', 501],               // invalid path
            ['replace', '/theme', 'invalid-theme', 400], // invalid theme
            ['add',     '/theme', 'light', 501],         // invalid operation
            ['replace', '/active', 'light', 501],        // not supported path
        ];
    }

    /**
     * Serial test PATCH /api/users/current: valid and invalid cases
     *
     * @test
     * @dataProvider patchThemeProvider
     *
     * @param string $op
     * @param string $path
     * @param string $value
     * @param int $status
     *
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    public function patchTheme(string $op, string $path, string $value, int $status)
    {
        $client = $this->getHttp();
        try {
            $response = $client->patch('/api/users/current',
                [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' =>
                        [
                            ["op" => $op, "path" => $path, "value" => $value]
                        ]
                ]
            );
            $this->assertEquals($status, $response->getStatusCode());
            $this->assertEmpty((string) $response->getBody(), 'Expected a response body');

            if ($value) {
                $this->assertEquals($value, $client->getCookieJar()->getCookieByName('theme')->getValue());
            } else {
                $this->assertNull($client->getCookieJar()->getCookieByName('theme'));
            }
        } catch (BadResponseException $e) {
            $this->assertEquals($status, $e->getCode());
            $this->assertStringContainsString('{"error":"', $e->getMessage());
        }
    }

}