<?php
/**
 * i18 test only
 */

//--- Make sure there is no visible errors!
error_reporting(E_ALL);
ini_set('display_errors', true);

//$connector = PhpConsole\Connector::getInstance();
require __DIR__ . '/../vendor/autoload.php';

//if (!\Core\Env::isDev()) {
//    die('i18n is dev tool only');
//}

echo '<pre>';
//var_dump($_SERVER);

use \Core\Locale;
use \Monolog\Logger;

$installedLocales = Locale::getInstalled();
var_dump($installedLocales);

$locale = $_GET['locale'] ?? $_SERVER['HTTP_ACCEPT_LANGUAGE'];

$locales = Locale::parseHttpAcceptLanguage($locale);
var_dump($locales);
//$locales = [$locale];
//var_dump($locales);

$logger = new Logger('i18n');
$logger->pushHandler(new \Monolog\Handler\ErrorLogHandler());
$logger->pushHandler(new \Monolog\Handler\StreamHandler("php://stdout"));
//$logger->pushHandler(new StreamHandler("php://stdout", $level));

$logger->info('TEST WILL INFO');
$logger->warn('TEST WILL WARNING');
$logger->alert('TEST WILL ALERT');

Locale::setLogger($logger);
$l = Locale::setLocale($locales);
var_dump("Used locale: $l");

//exit();

$results = gettext("by");
if ($results === "by") {
    echo "Original English was returned. Something wrong\n";
}
echo $results . "\n";

echo 'Extremely Happy: ' . _('Extremely Happy') . "\n";


echo "================================================\n";

//$locale = 'fr_FR';
$locale = $_GET['locale'] ?? 'fr_FR.UTF-8';
//$locale = 'fr';
//$locale = 'fr';
//if (isset($_GET["locale"])) $locale = $_GET["locale"];

$domain = 'happiness';

$results = putenv("LC_ALL=$locale");
if (!$results) {
    exit ('putenv failed');
}

// http://msdn.microsoft.com/en-us/library/39cwe7zf%28v=vs.100%29.aspx
//$results = setlocale(LC_ALL, $locale);
$results = setlocale(LC_ALL, $locale);
if (!$results) {
    exit ("setlocale failed: locale function is not available on this platform, or the given local does not exist in this environment ($locale)");
}

$results = bindtextdomain($domain, realpath(__DIR__ . '/../src/locale'));
echo 'new text domain is set: ' . $results. "\n";

$results = textdomain($domain);
echo 'current message domain is set: ' . $results. "\n";

$results = gettext("by");
if ($results === "by") {
    echo "Original English was returned. Something wrong\n";
}
echo $results . "\n";

echo 'Extremely Happy: ' . _('Extremely Happy') . "\n";


exit();
