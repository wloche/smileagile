<?php
/**
 * Class EmailTemplatesTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Tests\Core\UnitTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class EmailTemplatesTest
 *
 * The emails (src/templates/emails): an HTML version (built from MJML) and a text one each, both with the footer: the
 * service's name and version, not quoted
 *
 * @package Tests\UnitTests
 */
class EmailTemplatesTest extends UnitTest
{

    /** @var string The emails' folder */
    private const FOLDER = __DIR__ . '/../../src/templates/emails';

    /** @var string The footer's name and version */
    private const FOOTER = '{{ serviceName() }} v{{ serviceVersion() }}';

    /**
     * @return array<string, array{string}> By email: its name
     */
    public static function emailsProvider(): array
    {
        $emails = [];
        foreach (glob(self::FOLDER . '/mjml/*.mjml') as $mjml) {
            $name = basename($mjml, '.mjml');
            if (!in_array($name, ['header', 'footer'], true)) {
                $emails[$name] = [$name];
            }
        }

        return $emails;
    }

    /**
     * The text version: no HTML entity (plain text shows it as is), the footer; the HTML version: the footer
     *
     * @param string $name
     */
    #[Test]
    #[DataProvider('emailsProvider')]
    public function footer(string $name): void
    {
        $text = file_get_contents(self::FOLDER . "/$name.txt");
        $this->assertDoesNotMatchRegularExpression('/&[a-z]+;|&#\d+;/i', $text, "$name.txt: an HTML entity");
        $this->assertStringContainsString(self::FOOTER, $text, "$name.txt");

        $this->assertStringContainsString(self::FOOTER, file_get_contents(self::FOLDER . "/$name.html"), "$name.html: built from footer.mjml");
    }

}
