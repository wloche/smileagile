<?php
/**
 * Class ApiReferenceTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use ApiDocs\Spec;
use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class ApiReferenceTest
 *
 * The API's reference (guest.api-reference.html) and the dev stack's description (ApiDocs\Controller): the page points
 * to the description (RFC 8631's `service-desc`), the description served whole, the server-only routes too
 *
 * @package Tests\IntegrationTests
 */
class ApiReferenceTest extends IntegrationTest
{

    /**
     * The page: Swagger UI on the JSON description, the description linked for the tools
     */
    #[Test]
    public function page(): void
    {
        $response = self::guest()->get('/views/guest/documentation/API');
        $html = (string) $response->getBody();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('<link rel="service-desc" href="/openapi.json" type="application/json" />', $html);
        $this->assertStringContainsString('<link rel="service-desc" href="/openapi.yaml" type="application/yaml" />', $html);
        $this->assertStringContainsString('id="swagger-ui" class="api-reference" data-url="/openapi.json"', $html);
        $this->assertStringContainsString('data-servers-label="API server"', $html, "The servers list's name");
        $this->assertStringContainsString('<a href="/llms.txt">/llms.txt</a>', $html, "The site's index for the AI agents");
    }

    /**
     * The dev stack's description: generated, both formats, its server the address it's reached at, the server-only routes
     * included
     */
    #[Test]
    public function devDescription(): void
    {
        $json = self::guest()->get('/openapi.json');
        $this->assertSame(200, $json->getStatusCode());
        $this->assertStringStartsWith('application/json', $json->getHeaderLine('Content-Type'));
        $openapi = json_decode((string) $json->getBody(), true);
        $this->assertSame('3.1.0', $openapi['openapi'] ?? null);
        $this->assertSame([['url' => 'http://localhost']], $openapi['servers'], 'Its address, absolute: an API client\'s base URL');
        $this->assertSame([['bearerAuth' => []], ['cookieAuth' => []]], $openapi['security'], 'The Bearer first, for the API clients');
        $this->assertContains(Spec::SERVER_ONLY, array_column($openapi['tags'], 'name'), 'The full description');

        $yaml = self::guest()->get('/openapi.yaml');
        $this->assertSame(200, $yaml->getStatusCode());
        $this->assertStringStartsWith('application/yaml', $yaml->getHeaderLine('Content-Type'));
        $this->assertStringStartsWith('openapi: 3.1.0', (string) $yaml->getBody());

        $this->assertSame(404, self::guest()->get('/openapi.xml')->getStatusCode(), 'YAML or JSON only');
    }

    /**
     * A client without cookies
     *
     * @return Client
     */
    private static function guest(): Client
    {
        return new Client(['base_uri' => 'http://localhost/', 'http_errors' => false]);
    }

}
