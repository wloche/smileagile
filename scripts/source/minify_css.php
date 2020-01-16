<?php
/**
 * Minify the CSS
 *
 * @uses https://github.com/yui/yuicompressor/releases
 *
 * @package Tools
 */

use \Core\Env;

require_once __DIR__ . '../../../vendor/autoload.php';
require __DIR__ . '/classes/YuiCompressor.php';
require __DIR__ . '/classes/MinimizeFileObject.php';

try {
    Scripts\YuiCompressor::check();
} catch (\RuntimeException $e) {
    die($e->getMessage());
}

// iterate over all CSS

$tplDir = realpath(__DIR__ . '/../../public/css');
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tplDir), RecursiveIteratorIterator::LEAVES_ONLY) as $file)
{
    // force compilation
    /* @var $file SplFileObject */
    if (!$file->isFile()) {
        continue;
    }

    $miniFile = new \Scripts\MinimizeFileObject($file);

    if (!$miniFile->isExtension('css')) {
        echo $file->getFilename() . ": not a CSS\n";
        continue;
    }

    if ($miniFile->isMinified()) {
        echo $file->getFilename() . ": already minified\n";
        // --- Move to sub Dir
        continue;
    }

    if ($miniFile->isMinifiedExist()) {
        echo $file->getFilename() . ": min exists\n";
        // --- Move to sub Dir
        continue;
    }

    echo $file->getBasename() . ' | ' . $file->getBasename($file->getExtension()) . ' | ' . $file->getExtension() . ' | ' . "\n";
    // --- Minify
    // --- Move to sub Dir
}