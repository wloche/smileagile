<?php
/**
 * Class LegalPagesTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Core\Locale;
use Guest\ViewsController;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class LegalPagesTest
 *
 * The privacy policy and the terms and conditions: their last update, in words and in the page's language; linked
 * from the footer of every page, the error pages included
 *
 * @package Tests\IntegrationTests
 */
class LegalPagesTest extends IntegrationTest
{

    /**
     * The last update, in English and in French
     */
    #[Test]
    public function lastUpdate(): void
    {
        $this->unsetUserId();
        $english = Locale::longDate(ViewsController::LEGAL_LAST_UPDATE);

        foreach (['/views/guest/privacy', '/views/guest/terms'] as $page) {
            $this->assertStringContainsString("Last update: $english", (string) $this->getHttp()->get("$page?lang=en")->getBody(), $page);
            $this->assertMatchesRegularExpression('/Dernière mise à jour : \d{1,2} [a-zéû]+ \d{4}</u', (string) $this->getHttp()->get("$page?lang=fr")->getBody(), $page);
        }
    }

    /**
     * The footer links, on a page and on an error page
     */
    #[Test]
    public function footerLinks(): void
    {
        $this->unsetUserId();

        foreach (['/views/guest/documentation', '/views/guest/does-not-exist'] as $page) {
            try {
                $body = (string) $this->getHttp()->get($page)->getBody();
            } catch (\GuzzleHttp\Exception\ClientException $e) {
                $this->assertEquals(404, $e->getCode(), $page);
                $body = (string) $e->getResponse()->getBody();
            }
            $this->assertStringContainsString('href="/views/guest/privacy"', $body, $page);
            $this->assertStringContainsString('href="/views/guest/terms"', $body, $page);
        }
    }

}
