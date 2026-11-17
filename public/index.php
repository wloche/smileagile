<?php
/**
 * Index file
 *
 * @package Public
 */

declare(strict_types=1);

//--- Make sure there is no visible errors!
ini_set('display_errors', false);

(include __DIR__ . '/../vendor/autoload.php') or die('//ERROR// Run composer update!');

// Run application
try {
    $app = (new Core\App())->get();
    $app->run();
} catch (\Core\Exception\Env $e) {
    die('//ERROR// ' . $e->getMessage());
}