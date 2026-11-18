<?php
/**
 * Class LocalesTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Tests\Core\IntegrationTest;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class LocalesTest
 *
 * @package Tests\IntegrationTests
 */
class LocalesTest extends IntegrationTest
{

    /** Generic Check Pages Are Accessible test */
    use CheckPagesAreAccessibleTrait;

    /** @var array<array{string, bool}> Accessible Pages: read by CheckPagesAreAccessibleTrait (reflection) */
    protected const ACCESSIBLE_PAGES_PROVIDER = [
        ['/api/locales', true],
    ];

    /** User Id to be used for the tests */
    protected ?int $_userId = 1;

    /**
     * Test GET /api/locales
     */
    #[Test]
    public function getLocales(): void
    {
        $response = $this->getHttp()->get('/api/locales');

        //--- Basic
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');
        //--- Check the body is valid
        $json = @json_decode((string) $response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        $this->assertArrayHasKey('installed_locales', $json);
        $this->assertIsArray($json['installed_locales']);
        $this->assertArrayHasKey('requested_locale', $json);
        $this->assertArrayHasKey('used_locale', $json);
        $this->assertArrayHasKey('translation', $json);
    }

}