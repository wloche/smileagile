<?php
/**
 * Minify the JS, locally (terser, Scripts\JsMinifier)
 *
 * @package Tools
 */

require __DIR__ . '/../../vendor/autoload.php';

try {
    Scripts\JsMinifier::check();
} catch (\RuntimeException $e) {
    echo $e->getMessage() . "\n";
    exit(1);
}

// iterate over all JS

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
    try {
        $miniFile = Scripts\JsMinifier::minify($file);
    } catch (\RuntimeException $e) {
        echo $e->getMessage();
        exit(1);
    }
    // --- Move to sub Dir
    $miniFile->copy();
}