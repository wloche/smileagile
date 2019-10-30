<?php


namespace Core;

use \Monolog\Logger;
use \Core\Exception\Runtime;
use phpDocumentor\Reflection\DocBlock\Tags\Uses;

class Locale
{

    /** @var Logger Logger */
    private static $_logger;

    private static $_installed = [];

//    private const DEFAULT_LOCALES = [ 'en_US' ];
    private const DEFAULT_LOCALE = 'en_US';

    private static $_path;

    private static function _getPath()
    {
        if (self::$_path !== '') {
            return self::$_path;
        }

        return self::$_path = realpath(__DIR__ . '/../../locale');
    }

    public static function setLogger(Logger $logger): void
    {
        //self::$_logger = $logger;
    }

    private static function _logError($message): void
    {
        if (null !== self::$_logger) {
            self::$_logger->error($message);
        } else {
            echo $message;
            trigger_error($message, E_USER_WARNING);
        }
    }

    private static function _logNotice($message): void
    {
        if (null !== self::$_logger) {
            self::$_logger->notice($message);
        } else {
            echo $message;
            trigger_error($message, E_USER_NOTICE);
        }
    }

    public static function getInstalled(): array
    {
        if (count(self::$_installed)) {
            return self::$_installed;
        }

        $output = [];
        $res = [];
        exec('locale -a', $output, $res);
        if ($res !== 0 || !count($output)) {
            throw new Runtime("locale -a error: $res");
        }

        self::$_installed = $output;
        return $output;
    }


    /**
     * @param $locale
     * @return string
     *
     * @see https://www.php.net/manual/en/function.levenshtein.php
     */
    private static function _getSanitized($locale): string
    {
        $locale = trim($locale);

        if (in_array($locale, self::$_installed, true)) {
            echo "## Exact match: $locale\n";
            return $locale;
        }


        // no shortest distance found, yet
        $shortest = -1;
        $closest = '';

        $percent = 0;

        $lowerLocale = strtolower($locale);
        foreach (self::$_installed as $installedLocale) {
            $lowerInstalled = strtolower($installedLocale);

            //$lev = levenshtein($lowerInstalled, $lowerLocale);
            $lev = similar_text($lowerInstalled, $lowerLocale, $percent);
//            if ($lev === 0) {
            if ($percent === 1) {
                //-- Exact match
                echo "## Exact match: $installedLocale\n";
                return $installedLocale;
            }

//            if ($lev <= $shortest || $shortest < 0) {
            if ($percent > $shortest) {
                //--- Better match or first one
//                echo "## Better match: $lowerInstalled vs $lowerLocale: $lev\n";
                echo "## Better match: $lowerInstalled vs $lowerLocale: $percent\n";
                $closest  = $installedLocale;
//                $shortest = $lev;
                $shortest = $percent;
            }
        }

        echo "## Closest match: $closest\n";
        return $closest;
    }

    public static function setLocale(array $locales): string
    {
        if (!count($locales)) {
            //--- no locales provided (XHR queries?)
            return '';
        }

        $localesPath = self::_getPath();
        if ('' === $localesPath) {
            self::_logError('"' . __DIR__ . '/../../locale" is not a valid path');
            throw new \Core\Exception\Runtime('Wrong locales path');
        }

        $domain = 'happiness';
        foreach ($locales as $locale) {
            var_dump(__METHOD__ . "($locale)");
//            if (in_array($locale, self::DEFAULT_LOCALES, true)) {
            if ($locale === self::DEFAULT_LOCALE) {
                self::_logNotice("Default locale => nothing to apply '$locale'");
                return $locale;
            }
            var_dump(__METHOD__ . "($locale)");

            $locale = self::_getSanitized($locale);

            $results = putenv("LC_ALL=$locale");
            if (!$results) {
                self::_logError("putenv failed using '$locale'");
                continue;
            }
            $results = setlocale(LC_ALL, $locale);
            if (!$results) {
                self::_logError("setlocale failed using '$locale': check the installed locales");
                continue;
            }

            $results = bindtextdomain($domain, $localesPath);
            self::_logNotice('new text domain is set: ' . $results . ", path=$localesPath");

            $results = textdomain($domain);
            self::_logNotice('current message domain is set: ' . $results);

            $results = gettext("by");
            if ($results === "by") {
                self::_logError("Original English was returned. Something wrong");
            } else {
                self::_logNotice("Translated content was returned. ALL GOOD with $locale");
                return $locale;
            }
        }

        self::_logError("Could't find a match... back to the default: " . self::DEFAULT_LOCALE);
        return self::DEFAULT_LOCALE;
    }

    /**
     * @param string $s f.e. "en-US,en;q=0.9,fr;q=0.8"
     *
     * @return array f.e. ["en_US", "en", "fr"]
     */
    public static function parseHttpAcceptLanguage($s): array
    {
        $n = preg_match_all('/([a-z]{2}([_\-][A-Z]{2})?)/', $s, $res);
        if ($n === false) {
            return [];
        }


        var_dump('BEGIN ' . __METHOD__ . "($s)", $res, $res[0]);

        array_walk(
            $res[0],
            function (&$s) {
                if (strlen($s) === 2) {
                    //--- Missing the region
                    $s .= '_' . self::_getDefaultRegion($s);
                } else {
                    $s = str_replace('-', '_', $s);
                }
            }
        );

        var_dump('FINAL ' . __METHOD__ . "($s)", $res, $res[0]);

        return $res[0];
    }

    private static function _getDefaultRegion($language): string
    {
        switch ($language) {
            case 'en': return 'US';
            default: return strtoupper($language);
        }
    }

}
