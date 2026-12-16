<?php
/**
 * Class RepositoryLinksTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * The public repository: the pages that speak of the code link to it (and to its license), none says it isn't
 * public; in English and French
 *
 * @package Tests\IntegrationTests
 */
final class RepositoryLinksTest extends IntegrationTest
{
    /** @var string The repository */
    private const string REPOSITORY = 'https://github.com/wloche/smileagile';

    /** @var string Its license */
    private const string LICENSE = self::REPOSITORY . '/blob/main/LICENSE';

    /**
     * @return array<string, array{string, string[]}> [page, the links it has]
     */
    public static function pagesProvider(): array
    {
        $pages = [
            'Home'          => ['/', [self::REPOSITORY, self::LICENSE]],
            'FAQ'           => ['/views/guest/faq', [self::REPOSITORY, self::LICENSE]],
            'Documentation' => ['/views/guest/documentation', [self::REPOSITORY]],
        ];
        $all = [];
        foreach ($pages as $name => [$page, $links]) {
            $all[$name] = [$page . '?lang=en', $links];
            $all[$name . ', French'] = [$page . '?lang=fr', $links];
        }

        return $all;
    }

    /**
     * A page: its links to the repository, nothing saying it isn't public
     *
     * @param string $page
     * @param string[] $links
     */
    #[Test]
    #[DataProvider('pagesProvider')]
    public function pages(string $page, array $links): void
    {
        $response = (new Client(['base_uri' => 'http://localhost/', 'http_errors' => false]))->get($page);
        $this->assertSame(200, $response->getStatusCode(), $page);
        $body = (string) $response->getBody();

        foreach ($links as $link) {
            $this->assertStringContainsString('href="' . $link . '"', $body, $link);
        }
        $this->assertDoesNotMatchRegularExpression('/not public yet|pas encore public/i', $body, 'Nothing saying the repository is private');
    }
}
