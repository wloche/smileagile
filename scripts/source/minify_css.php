<?php
/**
 * Minify the CSS
 *
 * @uses \Scripts\YuiCompressor
 * @link https://github.com/yui/yuicompressor/releases YUI Compressor
 *
 * @package Tools
 */

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

try {
    Scripts\YuiCompressor::check();
} catch (RuntimeException $e) {
    die($e->getMessage());
}

// iterate over all CSS

$tplDir = realpath(__DIR__ . '/../../public/assets/css');
foreach (new \RecursiveDirectoryIterator($tplDir) as $file)
{
    // force compilation
    /** @var SplFileInfo $file */
    if (!$file->isFile()) {
        continue;
    }

    $miniFile = new \Scripts\MinimizeFileObject($file);

    if (!$miniFile->isExtension('css')) {
        continue;
    }

    if ($miniFile->isMinified()) {
        echo '-' . $file->getFilename() . ": already minified, copy\n";
        // --- Move to sub Dir
        $miniFile->copy();
        continue;
    }

    if ($miniFile->isMinifiedExist()) {
        // --- Move to sub Dir
        continue;
    }

    echo $file->getFilename() . ": to be minified and copy\n";
    $miniFile = Scripts\YuiCompressor::minify($file);
    // --- Move to sub Dir
    $miniFile->copy();
}