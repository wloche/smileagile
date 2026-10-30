<?php
/**
 * Class LegalPagesTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Core\Env;
use Core\Locale;
use Guest\ViewsController;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class LegalPagesTest
 *
 * The privacy policy and the terms and conditions: their last update, in words and in the page's language; linked
 * from the footer of every page, the error pages included. The vulnerability reports: security.txt, and how to report
 * on the privacy page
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

    /**
     * /.well-known/security.txt (RFC 9116): plain text, its fields, an expiry in the future and under a year
     */
    #[Test]
    public function securityTxt(): void
    {
        $this->unsetUserId();
        $fields = $this->securityTxtFields();

        $this->assertCount(1, $fields['Expires'] ?? [], 'Expires: once');
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $fields['Expires'][0]);
        $expires = new \DateTimeImmutable($fields['Expires'][0]);
        $this->assertGreaterThan(new \DateTimeImmutable(), $expires);
        $this->assertLessThan(new \DateTimeImmutable('+1 year'), $expires);

        //--- The security address (Core\Settings' contact_security), apart from the general contact
        $this->assertStringStartsWith('mailto:' . Env::getSecurityEmail() . '?subject=', $fields['Contact'][0] ?? '');
        $this->assertStringContainsString('security', $fields['Contact'][0]);
        $this->assertSame(['en, fr'], $fields['Preferred-Languages'] ?? []);
        $this->assertStringEndsWith('/.well-known/security.txt', $fields['Canonical'][0] ?? '');
        $this->assertStringEndsWith('/views/guest/privacy#security', $fields['Policy'][0] ?? '');
    }

    /**
     * The privacy policy's Security section, in English and in French: how to report a vulnerability, to security.txt's
     * contact, and a link to it
     */
    #[Test]
    public function reportingVulnerabilities(): void
    {
        $this->unsetUserId();
        $mailto = 'href="' . htmlspecialchars($this->securityTxtFields()['Contact'][0]) . '"';

        $texts = ['en' => 'Found a vulnerability? Write to:', 'fr' => 'Tu as trouvé une faille de sécurité ? Écris à :'];
        foreach ($texts as $language => $text) {
            $page = (string) $this->getHttp()->get("/views/guest/privacy?lang=$language")->getBody();
            $this->assertSame(1, preg_match('/<article class="message is-info" id="security">.*?<\/article>/s', $page, $section), $language);
            $this->assertStringContainsString($text, $section[0], $language);
            $this->assertStringContainsString($mailto, $section[0], $language);
            $this->assertStringContainsString('href="/.well-known/security.txt"', $section[0], $language);
        }
    }

    /**
     * @return array<string, string[]> security.txt's fields: name => its values
     */
    private function securityTxtFields(): array
    {
        $response = $this->getHttp()->get('/.well-known/security.txt');
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringStartsWith('text/plain', $response->getHeaderLine('Content-Type'));

        preg_match_all('/^([A-Za-z-]+): (.+)$/m', (string) $response->getBody(), $lines, PREG_SET_ORDER);
        $fields = [];
        foreach ($lines as [, $name, $value]) {
            $fields[$name][] = $value;
        }

        return $fields;
    }

}
