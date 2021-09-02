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
$debug  = (int) ($_GET['debug'] ?? 0);

$output = [];
$res = 0;
exec('locale -a', $output, $res);

echo '<h1>default</h1>';
echo '<h2>default then exec locale -a</h2>';
$json = json_encode($output);
var_dump(json_last_error_msg(), $output);

echo '<h2>default then utf8_encode locale -a</h2>';
$utf8Output = array_map('utf8_encode', $output);
$json = json_encode($utf8Output);
var_dump(json_last_error_msg(), $utf8Output);



$locale = 'fr_FR.UTF-8';
setlocale(LC_ALL, $locale);
putenv('LC_ALL='.$locale);
exec('locale -a', $output, $res);

echo '<h1>fr_FR.UTF-8</h1>';
echo '<h2>fr_FR.UTF-8 then exec locale -a</h2>';
$json = json_encode($output);
var_dump(json_last_error_msg(), $output);

echo '<h2>fr_FR.UTF-8 then utf8_encode locale -a</h2>';
$utf8Output = array_map('utf8_encode', $output);
$json = json_encode($utf8Output);
var_dump(json_last_error_msg(), $utf8Output);
