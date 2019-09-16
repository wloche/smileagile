<?php
/**
 * Index file
 *
 * @package Public
 */

//$connector = PhpConsole\Connector::getInstance();
require __DIR__ . '/../vendor/autoload.php';

// Run application
$app = (new Core\App())->get();
$app->run();
