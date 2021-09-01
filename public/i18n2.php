<?php
/**
 * i18 test only
 */

//--- Make sure there is no visible errors!
use Core\Locale;

error_reporting(E_ALL);
ini_set('display_errors', true);

//$connector = PhpConsole\Connector::getInstance();
require __DIR__ . '/../vendor/autoload.php';

$locale = $_GET['locale'] ?? $_SERVER['HTTP_ACCEPT_LANGUAGE'];
$debug  = $_GET['debug'] ?? false;

try {
    $installedLocales = Locale::getInstalled();
} catch (\Core\Exception\Runtime $e) {
    echo json_encode(
        [
            'line' => __LINE__,
            'error' => $e->getMessage()
        ]
    );
    exit();
}

$locales = Locale::parseHttpAcceptLanguage($locale);
try {
    $usedLocale = Locale::setLocale($locales);
} catch (\Core\Exception\Runtime $e) {
    echo json_encode(
        [
            'line' => __LINE__,
            'error' => $e->getMessage()
        ]
    );
    exit();
}

$translation = gettext("by");

if ($debug) {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<h1>installed_locales</h1>
<pre>';
    print_r($installedLocales);
    echo '</pre>
<h1>requested_locale</h1>
<pre>';
    print_r($locale);
    echo '</pre>
<h1>used_locale</h1>
<pre>';
    print_r($usedLocale);
    echo '</pre>
<h1>translation</h1>
<pre>';
    print_r($translation);
    echo '</pre>';
} else {
    header('Content-Type: application/json');
    echo json_encode([
        'installed_locales' => $installedLocales,
        'requested_locale' => $locale,
        'used_locale' => $usedLocale,
        'translation' => $translation
    ]);
}