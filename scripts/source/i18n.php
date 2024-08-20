<?php
/**
 * @see https://twig-extensions.readthedocs.io/en/latest/i18n.html
 */

require __DIR__ . '/../../vendor/autoload.php';
require __DIR__ . '/classes/FilesystemCache.php';
require __DIR__ . '/classes/FilesystemLoader.php';
require __DIR__ . '/classes/SortedFileIterator.php';

$tplDir = realpath(__DIR__ . '/../../src/templates');
$tmpDir = '/tmp/cache/i18n/';

$cache = new Scripts\FilesystemCache($tmpDir);

$loader = new Scripts\FilesystemLoader($tplDir);

// force auto-reload to always have the latest version of the template
$twig = new \Twig\Environment($loader, array(
    'cache' => $cache,
    'auto_reload' => false
));
$twig->addExtension(new \Core\Twig\I18nExtension());
$twig->addExtension(new \Core\Twig\AppExtension());
$twig->addExtension(new \Core\Twig\AssetExtension());

// configure Twig the way you want

// iterate over all your templates
foreach (new \Scripts\SortedFileIterator(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tplDir), RecursiveIteratorIterator::LEAVES_ONLY)) as $file)
{
    // force compilation
    if ($file->isFile()) {
        $tplName = str_replace($tplDir.'/', '', $file);
        echo "> $tplName\n";
        try {
            $twig->load($tplName);
        } catch (\Twig\Error\Error $e) {
            trigger_error(get_class($e) . ': ' . $e->getMessage(), E_USER_WARNING);
            echo '  # ERROR: ' . get_class($e) . ': ' . $e->getMessage() . "\n";
        }
    }
}