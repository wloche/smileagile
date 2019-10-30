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

    private const DEFAULT_LOCALES = ['en_US'];

    public static function setLogger(Logger $logger): void
    {
        self::$_logger = $logger;
    }

    private static function _logError($message): void
    {
        if (null !== self::$_logger) {
            self::$_logger->error($message);
        }
    }

    private static function _logNotice($message): void
    {
        if (null !== self::$_logger) {
            self::$_logger->notice($message);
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

    private static function _getSanitized($locale): string
    {
        $locale = trim($locale);

        if (in_array($locale, self::$_installed, true)) {
            return $locale;
        }

        $lowerLocale = strtolower($locale);
        foreach (self::$_installed as $installedLocale) {
            $lowerInstalled = strtolower($installedLocale);
            if ($lowerInstalled === $lowerLocale) {
                return $installedLocale;
            }

            if (strpos($lowerInstalled, $lowerLocale) === 0) {
                return $installedLocale;
            }
        }

        return '';
    }

    public static function setLocale(array $locales): bool
    {
        $domain = 'happiness';
        foreach ($locales as $locale) {
            if (in_array($locale, self::DEFAULT_LOCALES, true)) {
                return true;
            }

            $locale = self::_getSanitized($locale);

            $results = putenv("LC_ALL=$locale");
            if (!$results) {
                self::_logError("putenv failed using '$locale'");
            }
            $results = setlocale(LC_ALL, $locale);
            if (!$results) {
                self::_logError("setlocale failed using '$locale': check the installed locales");
            }

            $results = bindtextdomain($domain, realpath(__DIR__ . '/../../locale'));
            self::_logNotice('new text domain is set: ' . $results . ", path=" . realpath(__DIR__ . '/../../locale'));

            $results = textdomain($domain);
            self::_logNotice('current message domain is set: ' . $results);

            $results = gettext("by");
            if ($results === "by") {
                self::_logError("Original English was returned. Something wrong");
            } else {
                self::_logNotice("Translated content was returned. ALL GOOD with $locale");
                return true;
            }
        }

        self::_logError("Could't find a match...");
        return false;
    }

    /**
     * @param string $s f.e. "en-US,en;q=0.9,fr;q=0.8"
     *
     * @return array f.e. ["en_US", "en", "fr"]
     */
    public static function parseHttpAcceptLanguage($s): array
    {
        $n = preg_match_all('/([a-z]{2}(\-[A-Z]{2})?)/', $s, $res);
        if ($n === false) {
            return [];
        }

        array_walk(
            $res[0],
            function (&$s) { $s = str_replace('-', '_', $s); }
        );

        return $res[0];
    }

}
