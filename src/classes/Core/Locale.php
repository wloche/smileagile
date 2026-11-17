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
    private static array $_installed = [];
    /** @var string Default locale */
    public const DEFAULT_LOCALE = 'en_US';
    /** Path where the <language>/LC_MESSAGES/happiness.po files are */
    private static string $_path = '';
    /** Current locale */
    private static string $_locale = self::DEFAULT_LOCALE;

    /**
     * Get the current locale
     *
     * @return string f.e. fr_FR.utf8
     */
    public static function getLocale(): string
    {
        return self::$_locale;
    }

    /**
     * Get the current locale
     *
     * @return string f.e. fr-FR
     */
    public static function getHtmlLocale(): string
    {
        return str_replace('_', '-', explode('.', self::$_locale)[0]);
    }

    /**
     * Get the locales path
     *
     * @return string Path
     *
     * @throws Runtime
     */
    private static function _getPath(): string
    {
        if (self::$_path !== '') {
            return self::$_path;
        }

        $path = realpath(__DIR__ . '/../../locale');
        if ($path === false) {
            throw new Runtime('Wrong locales path');
        }
        return self::$_path = $path;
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
    private static function _isInstalled(string $locale): bool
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
        if (count(self::$_installed)) {
            return self::$_installed;
        }

        $output = [];
        $res = 0;
        exec('locale -a', $output, $res);
        if ($res !== 0 || !count($output)) {
            throw new Runtime("locale -a error: $res");
        }

        self::$_installed = $output;
        return $output;
    }

    /**
     * Get the closest locale that is installed (but may not have the translations yet...)
     *
     * Note: levenshtein() was not working so fine for this usecase. similar_text() seems better.
     *
     * @param string $locale
     *
     * @return string
     *
     * @throws Runtime
     *
     * @todo Still sending the closest or of self::DEFAULT_LOCALE?
     * @todo Log the missing translations?
     */
    private static function _getSanitized(string $locale): string
    {
        $locale = trim($locale);

        if (self::_isInstalled($locale)) {
            return $locale;
        }

        //--- no shortest distance found, yet
        $shortest = -1;
        $closest = '';

        $percent = 0;

        $lowerLocale = strtolower($locale);
        foreach (self::getInstalled() as $installedLocale) {
            $lowerInstalled = strtolower($installedLocale);

            similar_text($lowerInstalled, $lowerLocale, $percent);
            if ($percent === 100.0) {
                //-- Exact match
                return $installedLocale;
            }

            if ($percent > $shortest) {
                //--- Better match or first one
                $closest  = $installedLocale;
                $shortest = $percent;
            }
        }

        return $closest;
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
            //--- no locales provided (XHR queries?)
            return self::$_locale = self::DEFAULT_LOCALE;
        }

        $localesPath = self::_getPath();
        $domain = 'happiness';
        foreach ($locales as $locale) {
            if ($locale === self::DEFAULT_LOCALE) {
                //--- Default locale: nothing to apply
                return self::$_locale = $locale;
            }

            $locale = self::_getSanitized($locale);

            if (!putenv("LC_ALL=$locale")) {
                continue;
            }
            //--- GNU gettext reads LANGUAGE before LC_ALL: unset (f.e. Composer's scripts run with LANGUAGE=C)
            putenv('LANGUAGE');
            if (!setlocale(LC_ALL, $locale)) {
                //--- Not installed
                continue;
            }

            bindtextdomain($domain, $localesPath);
            textdomain($domain);

            //--- The English text returned: no translations for this locale, the next one
            if (gettext("by") !== "by") {
                self::$_locale = $locale;
                return self::getHtmlLocale();
            }
        }

        //--- No match: back to the default
        return self::$_locale = self::DEFAULT_LOCALE;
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
                $s .= '_' . self::_getDefaultRegion($s);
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
    private static function _getDefaultRegion(string $language): string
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
