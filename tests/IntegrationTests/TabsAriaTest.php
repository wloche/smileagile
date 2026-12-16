<?php
/**
 * Class TabsAriaTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use DOMDocument;
use DOMElement;
use DOMXPath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class TabsAriaTest
 *
 * The tabs as the ARIA roles have them (Lighthouse's aria-required-children, aria-required-parent, listitem): a
 * tablist's items without their list role (`presentation`), a tab right in its tablist; each panel labelled by a tab
 *
 * @package Tests\IntegrationTests
 */
class TabsAriaTest extends IntegrationTest
{

    /** @var int|null My Profile's tabs: a signed-in user */
    protected ?int $userId = 1;

    /**
     * The pages with tabs
     *
     * @return string[][]
     */
    public static function pagesProvider(): array
    {
        return [
            ['/views/guest/documentation/MCP-StepByStep'],
            ['/views/guest/documentation/Skills-StepByStep'],
            ['/views/users/current'],
        ];
    }

    /**
     * A tablist's children: `presentation` items holding a tab each; a tab's controlled panel there, labelled by a tab
     *
     * @param string $page The page
     */
    #[Test]
    #[DataProvider('pagesProvider')]
    public function tabs(string $page): void
    {
        $response = $this->getHttp()->get($page . '?lang=en');
        $this->assertSame(200, $response->getStatusCode(), $page);

        $dom = new DOMDocument();
        @$dom->loadHTML((string) $response->getBody());
        $xpath = new DOMXPath($dom);

        $tablists = $xpath->query('//*[@role="tablist"]');
        $this->assertNotFalse($tablists);
        $this->assertGreaterThan(0, $tablists->length, "$page: its tabs");
        foreach ($tablists as $tablist) {
            $this->assertInstanceOf(DOMElement::class, $tablist);
            foreach ($xpath->query('./*', $tablist) ?: [] as $item) {
                $this->assertInstanceOf(DOMElement::class, $item);
                $this->assertSame('presentation', $item->getAttribute('role'), "$page: a tablist's {$item->tagName}, not a list item");
                $tabs = $xpath->query('./*[@role="tab"]', $item);
                $this->assertSame(1, $tabs ? $tabs->length : 0, "$page: a tab in each item");
            }
        }

        foreach ($xpath->query('//*[@role="tab"]') ?: [] as $tab) {
            $this->assertInstanceOf(DOMElement::class, $tab);
            $this->assertNotSame('', $tab->getAttribute('id'), "$page: a tab's id, its panel's label");
            $this->assertNotNull($dom->getElementById($tab->getAttribute('aria-controls')), "$page: {$tab->getAttribute('id')}'s panel");
        }

        foreach ($xpath->query('//*[@role="tabpanel"]') ?: [] as $panel) {
            $this->assertInstanceOf(DOMElement::class, $panel);
            $label = $dom->getElementById($panel->getAttribute('aria-labelledby'));
            $this->assertSame('tab', $label?->getAttribute('role'), "$page: {$panel->getAttribute('id')} labelled by a tab");
        }
    }

}
