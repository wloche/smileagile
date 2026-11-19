<?php
/**
 * Class LocaleChoiceTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class LocaleChoiceTest
 *
 * {@see Locale::setLocale()} from a browser's languages (`Accept-Language`): a language is matched only by a locale of
 * the same language (another region included), never by another language; otherwise the browser's next language, then
 * English. A language asked without translations traced once (a notice), English aside.
 *
 * @package Tests\UnitTests
 */
class LocaleChoiceTest extends UnitTest
{

    /**
     * [Accept-Language, the locale chosen (HTML), "by" in it, the languages traced]
     *
     * @return array<string, array{string, string, string, string[]}>
     */
    public static function languages(): array
    {
        return [
            //--- Without translations: English, traced
            'Italian'                     => ['it-IT', 'en_US', 'by', ['it']],
            'Chinese'                     => ['zh-CN', 'en_US', 'by', ['zh']],
            'Japanese'                    => ['ja', 'en_US', 'by', ['ja']],
            'Portuguese'                  => ['pt-BR', 'en_US', 'by', ['pt']],
            'not a language'              => ['zz', 'en_US', 'by', ['zz']],
            //--- Another region of a translated language
            'French, Canada'              => ['fr-CA', 'fr-FR', 'par', []],
            'German, Austria'             => ['de-AT', 'de-DE', 'von', []],
            //--- The browser's next language
            'Italian, then French'        => ['it-IT,fr;q=0.8', 'fr-FR', 'par', ['it']],
            //--- English: never traced
            'English, UK'                 => ['en-GB', 'en_US', 'by', []],
            'English, then French'        => ['en-US,en;q=0.9,fr;q=0.8', 'en_US', 'by', []],
            'none'                        => ['', 'en_US', 'by', []],
            //--- The vote page's languages
            'German'                      => ['de', 'de-DE', 'von', []],
            'Spanish'                     => ['es', 'es-ES', 'por', []],
            'French'                      => ['fr', 'fr-FR', 'par', []],
            'Russian'                     => ['ru', 'ru-RU', 'от', []],
            'Serbian'                     => ['sr', 'sr-RS', 'od', []],
            'Hindi'                       => ['hi', 'hi-IN', '_by_', []],
            'Telugu'                      => ['te', 'te-IN', '_by_', []],
        ];
    }

    /**
     * The locale chosen for a browser's languages, and the languages traced
     *
     * @param string[] $traced
     */
    #[Test]
    #[DataProvider('languages')]
    public function choice(string $acceptLanguage, string $locale, string $by, array $traced): void
    {
        $current = Locale::getLocale();
        $notices = [];
        set_error_handler(function (int $level, string $message) use (&$notices): bool {
            $notices[] = $message;
            return true;
        }, E_USER_NOTICE);
        try {
            $this->assertSame($locale, Locale::setLocale(Locale::parseHttpAcceptLanguage($acceptLanguage)));
            $this->assertSame($by, _('by'), 'Its texts');
        } finally {
            restore_error_handler();
            Locale::setLocale(Locale::parseHttpAcceptLanguage($current));
        }

        $this->assertSame(
            $traced ? ['Languages without translations: ' . implode(', ', $traced)] : [],
            $notices,
            'One notice, naming the languages without translations'
        );
    }

}
