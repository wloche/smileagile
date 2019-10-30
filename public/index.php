<?php
/**
 * Index file
 *
 * @package Public
 */

//--- Make sure there is no visible errors!
ini_set('display_errors', false);

//$connector = PhpConsole\Connector::getInstance();
require __DIR__ . '/../vendor/autoload.php';

// Run application
$app = (new Core\App())->get();
$app->run();
