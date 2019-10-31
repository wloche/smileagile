<?php
/**
 * @see https://twig-extensions.readthedocs.io/en/latest/i18n.html
 */
require __DIR__ . '/../../vendor/autoload.php';

$tplDir = realpath(__DIR__ . '/../../src/templates');
$tmpDir = '/tmp/cache/i18n/';
//$loader = new Twig_Loader_Filesystem($tplDir);
$loader = new \Twig\Loader\FilesystemLoader($tplDir);

// force auto-reload to always have the latest version of the template
$twig = new \Twig\Environment($loader, array(
    'cache' => $tmpDir,
    'auto_reload' => true
));
$twig->addExtension(new \Twig\Extensions\I18nExtension());
//$twig->addExtension(new Twig_Extensions_Extension_I18n());
// configure Twig the way you want

// iterate over all your templates
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tplDir), RecursiveIteratorIterator::LEAVES_ONLY) as $file)
{
    // force compilation
    if ($file->isFile()) {
        $twig->loadTemplate(str_replace($tplDir.'/', '', $file));
    }
}