<?php
/**
 * Class LocaleSwitchTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Locale;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class LocaleSwitchTest
 *
 * {@see Locale::setLocale()}: switches the texts' language in the process (f.e. an email in its recipient's), whatever
 * the environment: GNU gettext reads LANGUAGE before LC_ALL, and Composer's scripts (`composer test`) run with
 * LANGUAGE=C.
 *
 * @package Tests\UnitTests
 */
class LocaleSwitchTest extends UnitTest
{

    /**
     * French with LANGUAGE=C in the environment, then back to English
     */
    #[Test]
    public function switchDespiteLanguageVariable(): void
    {
        $current = Locale::getLocale();
        $language = getenv('LANGUAGE');
        putenv('LANGUAGE=C');
        try {
            Locale::setLocale(Locale::parseHttpAcceptLanguage('fr_FR'));
            $this->assertEquals('par', _('by'), 'In French');

            Locale::setLocale(Locale::parseHttpAcceptLanguage('en_US'));
            $this->assertEquals('by', _('by'), 'Back to English');
        } finally {
            Locale::setLocale(Locale::parseHttpAcceptLanguage($current));
            putenv($language === false ? 'LANGUAGE' : "LANGUAGE=$language");
        }
    }

    /**
     * French, then the default asked (no language: an empty list, as a request without cookie, parameter nor header;
     * or the default exactly): English, the French undone (the process's locale, kept from one request to the next)
     */
    #[Test]
    public function defaultUndoesAPreviousLanguage(): void
    {
        $current = Locale::getLocale();
        try {
            foreach (['no language' => [], 'the default' => [Locale::DEFAULT_LOCALE], 'none installed' => ['xx_XX']] as $case => $locales) {
                Locale::setLocale(Locale::parseHttpAcceptLanguage('fr_FR'));
                $this->assertEquals('par', _('by'), "$case: in French first");

                //--- A language without translations is traced (a notice): expected here
                set_error_handler(static fn (): bool => true, E_USER_NOTICE);
                try {
                    $this->assertSame(Locale::DEFAULT_LOCALE, Locale::setLocale($locales), $case);
                } finally {
                    restore_error_handler();
                }
                $this->assertEquals('by', _('by'), "$case: back to English");
                $this->assertSame(Locale::DEFAULT_LOCALE, Locale::getLocale(), $case);
            }
        } finally {
            Locale::setLocale(Locale::parseHttpAcceptLanguage($current));
        }
    }

    /**
     * The reset keeps UTF-8 for the locale-aware functions, when the system has it
     */
    #[Test]
    public function resetKeepsUtf8(): void
    {
        Locale::reset();

        $this->assertMatchesRegularExpression('/^C(\.(UTF-8|utf8))?$/', (string) setlocale(LC_ALL, '0'));
        $this->assertSame('Équipe.png', basename('/tmp/Équipe.png'));
    }

}
