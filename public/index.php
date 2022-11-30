<?php
/**
 * Index file
 *
 * @package Public
 */

//--- Make sure there is no visible errors!
ini_set('display_errors', false);

//$connector = PhpConsole\Connector::getInstance();
require __DIR__ . '/../vendor/autoload.php' | die('Run composer update!');

// Run application
$app = (new Core\App())->get();
$app->run();
