<?php
/**
 * Class Locale
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

use Core\Exception\Runtime;

/**
 * Class Locale
 *
 * @package Core
 */
class Locale
{

    /** @var string[] Installed locales */
    private static array $installed = [];
    /** Default locale */
    public const string DEFAULT_LOCALE = 'en_US';
    /** Path where the <language>/LC_MESSAGES/happiness.po files are */
    private static string $path = '';
    /** Current locale */
    private static string $locale = self::DEFAULT_LOCALE;

    /**
     * Get the current locale
     *
     * @return string f.e. fr_FR.utf8
     */
    public static function getLocale(): string
    {
        return self::$locale;
    }

    /**
     * Get the current locale
     *
     * @return string f.e. fr-FR
     */
    public static function getHtmlLocale(): string
    {
        return str_replace('_', '-', explode('.', self::$locale)[0]);
    }

    /**
     * Get the locales path
     *
     * @return string Path
     *
     * @throws Runtime
     */
    private static function getPath(): string
    {
        if (self::$path !== '') {
            return self::$path;
        }

        $path = realpath(__DIR__ . '/../../locale');
        if ($path === false) {
            throw new Runtime('Wrong locales path');
        }
        return self::$path = $path;
    }

    /**
     * Check whether a locale is installed
     *
     * @param string $locale Locale
     *
     * @return bool
     *
     * @throws Runtime
     */
    private static function isInstalled(string $locale): bool
    {
        return (in_array($locale . '.utf8', self::getInstalled(), true)) ;
    }

    /**
     * Get the installed locales
     *
     * @return string[] F.e. ["C.utf8", "en_US.utf8", "fr_FR.utf8"]
     *
     * @throws Runtime
     */
    public static function getInstalled(): array
    {
        if (count(self::$installed)) {
            return self::$installed;
        }

        $output = [];
        $res = 0;
        exec('locale -a', $output, $res);
        if ($res !== 0 || !count($output)) {
            throw new Runtime("locale -a error: $res");
        }

        self::$installed = $output;
        return $output;
    }

    /**
     * The installed locale of a locale's language (it may have no translations): itself, or another region of the same
     * language (f.e. fr_CA: fr_FR.utf8); none for a language not installed, never another language's
     *
     * @param string $locale f.e. fr_CA.utf8, fr_CA
     *
     * @return string|null f.e. fr_FR.utf8
     *
     * @throws Runtime
     */
    private static function getSanitized(string $locale): ?string
    {
        $locale = trim($locale);

        if (self::isInstalled($locale)) {
            return $locale;
        }

        $language = self::getLanguage($locale);
        $sameLanguage = null;
        foreach (self::getInstalled() as $installedLocale) {
            if (strcasecmp($installedLocale, $locale) === 0) {
                //--- Itself (f.e. fr_FR.utf8)
                return $installedLocale;
            }
            if ($sameLanguage === null && self::getLanguage($installedLocale) === $language) {
                //--- Another region of the language, the first one installed
                $sameLanguage = $installedLocale;
            }
        }

        return $sameLanguage;
    }

    /**
     * The language of a locale
     *
     * @param string $locale f.e. fr_CA.utf8
     *
     * @return string f.e. fr
     */
    private static function getLanguage(string $locale): string
    {
        return strtolower((string) strtok($locale, '_.'));
    }

    /**
     * Trace the languages asked without translations, English aside (its texts are the originals): which languages the
     * visitors ask for
     *
     * @param array<string, true> $languages f.e. ['it' => true]
     */
    private static function traceMissing(array $languages): void
    {
        unset($languages['en']);
        if (count($languages)) {
            trigger_error('Languages without translations: ' . implode(', ', array_keys($languages)), E_USER_NOTICE);
        }
    }

    /**
     * Back to the default locale, English, whatever was set before: gettext then returns the strings as written. The
     * locale is the process's (putenv(), setlocale()): an Apache process keeps it from one request to the next, a
     * request without a language (no cookie, parameter nor header) would otherwise get the previous one's. UTF-8 kept
     * for the locale-aware functions (f.e. basename()) when the system has it
     */
    public static function reset(): string
    {
        $locale = setlocale(LC_ALL, 'C.UTF-8', 'C.utf8', 'C') ?: 'C';
        putenv("LC_ALL=$locale");
        putenv('LANGUAGE');

        return self::$locale = self::DEFAULT_LOCALE;
    }

    /**
     * Set a locale from a prioritized list
     *
     * @param string[] $locales Prioritized locales
     *
     * @return string
     *
     * @throws Runtime
     */
    public static function setLocale(array $locales): string
    {
        if (!count($locales)) {
            //--- No language asked (no cookie, parameter nor header: f.e. curl, an agent): the default, a previous one undone
            return self::reset();
        }

        $localesPath = self::getPath();
        $domain = 'happiness';
        //--- The languages asked without translations, traced once
        $missing = [];
        foreach ($locales as $locale) {
            if ($locale === self::DEFAULT_LOCALE) {
                //--- The default locale: a previous one undone
                self::traceMissing($missing);
                return self::reset();
            }

            $language = self::getLanguage($locale);
            $installed = self::getSanitized($locale);
            if ($installed === null || !putenv("LC_ALL=$installed")) {
                //--- The language not installed: the next one
                $missing[$language] = true;
                continue;
            }
            //--- GNU gettext reads LANGUAGE before LC_ALL: unset (f.e. Composer's scripts run with LANGUAGE=C)
            putenv('LANGUAGE');
            if (!setlocale(LC_ALL, $installed)) {
                //--- Not installed
                $missing[$language] = true;
                continue;
            }

            bindtextdomain($domain, $localesPath);
            textdomain($domain);

            //--- The English text returned: no translations for this locale, the next one
            if (gettext("by") !== "by") {
                self::traceMissing($missing);
                self::$locale = $installed;
                return self::getHtmlLocale();
            }
            $missing[$language] = true;
        }

        //--- No match: back to the default, a previous one undone
        self::traceMissing($missing);
        return self::reset();
    }

    /**
     * Parse the HTTP Accept Languages
     *
     * To ensure a higher resilience, add the '.utf8' suffix and add a default region.
     *
     * @param string $s f.e. "en-US,en;q=0.9,fr;q=0.8"
     *
     * @return string[] f.e. ["fr_FR.utf8", "fr_FR", "en_US.utf8", "en_US"]
     */
    public static function parseHttpAcceptLanguage(string $s): array
    {
        $n = preg_match_all('/([a-z]{2}([_\-][A-Z]{2})?)/', $s, $res);
        if ($n === false) {
            return [];
        }

        $r = [];
        foreach (array_unique($res[0]) as $s) {
            if (strlen($s) === 2) {
                //--- Missing the region
                $s .= '_' . self::getDefaultRegion($s);
            } else {
                $s = str_replace('-', '_', $s);
            }

            $r[] = $s . '.utf8';
            $r[] = $s;
        }

        return array_unique($r);
    }

    /**
     * A date in words, in the current language: f.e. "October 5, 2026", "5 octobre 2026"
     *
     * Without the intl extension: the month names and the order come from the translations.
     *
     * @param string $date f.e. 2026-10-05
     *
     * @return string The date as given if it isn't one
     */
    public static function longDate(string $date): string
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            return $date;
        }

        $months = [
            1 => _('January'), _('February'), _('March'), _('April'), _('May'), _('June'),
            _('July'), _('August'), _('September'), _('October'), _('November'), _('December'),
        ];

        //--- The order and the punctuation of a date in words: 1$ the month, 2$ the day, 3$ the year
        return sprintf(_('%1$s %2$d, %3$d'), $months[(int) $parsed->format('n')], (int) $parsed->format('j'), (int) $parsed->format('Y'));
    }

    /**
     * A short date, in the current language, without the year: f.e. "Oct 5", "5 oct."
     *
     * @param string $date f.e. 2026-10-05
     *
     * @return string The date as given if it isn't one
     */
    public static function shortDate(string $date): string
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            return $date;
        }

        $months = [
            1 => _('Jan'), _('Feb'), _('Mar'), _('Apr'), _('May'), _('Jun'),
            _('Jul'), _('Aug'), _('Sep'), _('Oct'), _('Nov'), _('Dec'),
        ];

        //--- The order of a short date: 1$ the month, 2$ the day
        return sprintf(_('%1$s %2$d'), $months[(int) $parsed->format('n')], (int) $parsed->format('j'));
    }

    /**
     * Get the default region of a given language
     *
     * @param string $language Language f.e. fr
     *
     * @return string f.e. FR
     */
    private static function getDefaultRegion(string $language): string
    {
        switch ($language) {
            case 'en': return 'US';
            case 'hi':
            case 'te': return 'IN';
            case 'sr': return 'RS';
            default: return strtoupper($language);
        }
    }

}
