<?php
/**
 * @see https://twig-extensions.readthedocs.io/en/latest/i18n.html
 */

use Core\AppTwigExtension;

require __DIR__ . '/../../vendor/autoload.php';

$tplDir = realpath(__DIR__ . '/../../src/templates');
$tmpDir = '/tmp/cache/i18n/';

$loader = new \Twig\Loader\FilesystemLoader($tplDir);

// force auto-reload to always have the latest version of the template
$twig = new \Twig\Environment($loader, array(
    'cache' => $tmpDir,
    'auto_reload' => true
));
$twig->addExtension(new \Twig\Extensions\I18nExtension());
$twig->addExtension(new AppTwigExtension());

// configure Twig the way you want

// iterate over all your templates
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tplDir), RecursiveIteratorIterator::LEAVES_ONLY) as $file)
{
    // force compilation
    if ($file->isFile()) {
        $twig->loadTemplate(str_replace($tplDir.'/', '', $file));
    }
}