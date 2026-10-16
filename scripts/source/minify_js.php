<?php
/**
 * Minify the JS
 *
 * @uses https://github.com/yui/yuicompressor/releases
 *
 * @package Tools
 */

require __DIR__ . '/../../vendor/autoload.php';

//try {
//    Scripts\YuiCompressor::check();
//} catch (\RuntimeException $e) {
//    die($e->getMessage());
//}

// iterate over all CSS

$tplDir = realpath(__DIR__ . '/../../public/assets/js');
foreach (new RecursiveDirectoryIterator($tplDir) as $file)
{
    // force compilation
    /* @var $file SplFileObject */
    if (!$file->isFile()) {
        continue;
    }

    $miniFile = new \Scripts\MinimizeFileObject($file);

    if (!$miniFile->isExtension('js')) {
//        echo $file->getFilename() . ": not a CSS\n";
        continue;
    }

    if ($miniFile->isMinified()) {
        echo '-' . $file->getFilename() . ": already minified, copy\n";
        // --- Move to sub Dir
        $miniFile->copy();
        continue;
    }

    if ($miniFile->isMinifiedExist()) {
        echo $file->getFilename() . ": min exists\n";
        // --- Move to sub Dir
//        $miniFile->copy();
        continue;
    }

//    echo $file->getRealPath() . ' | ' . $file->getBasename($file->getExtension()) . ' | ' . $file->getExtension() . ' | ' . "\n";
    echo $file->getFilename() . ": to be minified and copy\n";
//    $miniFile = Scripts\YuiCompressor::minify($file);

    try {
        $miniFile = Scripts\JsMinifier::minify($file);
    } catch (\RuntimeException $e) {
        echo $e->getMessage();
        exit(1);
    }
    // --- Move to sub Dir
    $miniFile->copy();
}