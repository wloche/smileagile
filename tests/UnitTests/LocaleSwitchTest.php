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

}
