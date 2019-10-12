<?php
/**
 * Index file
 *
 * @package Public
 */


//$locale = Locale::acceptFromHttp($_SERVER['HTTP_ACCEPT_LANGUAGE']);
//$locale = locale_accept_from_http($_SERVER['HTTP_ACCEPT_LANGUAGE']);

$locale = 'fr_FR';
//$locale = 'fr_FR.UTF-8';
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
$results = setlocale(LC_ALL, 'fr_FR');
if (!$results) {
    exit ('setlocale failed: locale function is not available on this platform, or the given local does not exist in this environment');
}

$results = bindtextdomain($domain, realpath(__DIR__ . '/../src/locale'));
//echo 'new text domain is set: ' . $results. "\n";

$results = textdomain($domain);
//echo 'current message domain is set: ' . $results. "\n";

/*
$results = gettext("by");
if ($results === "by") {
    echo "Original English was returned. Something wrong\n";
}
echo $results . "\n";

echo 'Extremely Happy: ' . _('Extremely Happy') . "\n";
*/
//exit();

//--- Make sure there is no visible errors!
ini_set('display_errors', false);

//$connector = PhpConsole\Connector::getInstance();
require __DIR__ . '/../vendor/autoload.php';

// Run application
$app = (new Core\App())->get();
$app->run();
