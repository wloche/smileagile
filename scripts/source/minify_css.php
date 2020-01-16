<?php
/**
 * Minify the CSS
 *
 * @uses https://github.com/yui/yuicompressor/releases
 *
 * @package Tools
 */

use \Core\Env;

require_once __DIR__ . '/../../../vendor/autoload.php';
require __DIR__ . '/classes/YuiCompressor.php';
require __DIR__ . '/classes/MinimizeFileObject.php';

try {
    Scripts\YuiCompressor::check();
} catch (RuntimeException $e) {
    die($e->getMessage());
}

// iterate over all CSS

$tplDir = realpath(__DIR__ . '/../../public/css');
//foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tplDir), RecursiveIteratorIterator::LEAVES_ONLY) as $file)
foreach (new \RecursiveDirectoryIterator($tplDir) as $file)
{
    // force compilation
    /* @var $file SplFileObject */
    if (!$file->isFile()) {
        continue;
    }

    $miniFile = new \Scripts\MinimizeFileObject($file);

    if (!$miniFile->isExtension('css')) {
//        echo $file->getFilename() . ": not a CSS\n";
        continue;
    }

    if ($miniFile->isMinified()) {
        echo $file->getFilename() . ": already minified, copy\n";
        // --- Move to sub Dir
        $miniFile->copy();
        continue;
    }

    if ($miniFile->isMinifiedExist()) {
//        echo $file->getFilename() . ": min exists\n";
        // --- Move to sub Dir
//        $miniFile->copy();
        continue;
    }

//    echo $file->getRealPath() . ' | ' . $file->getBasename($file->getExtension()) . ' | ' . $file->getExtension() . ' | ' . "\n";
    echo $file->getFilename() . ": to be minified and copy\n";
    $miniFile = Scripts\YuiCompressor::minify($file);
    // --- Move to sub Dir
    $miniFile->copy();
}