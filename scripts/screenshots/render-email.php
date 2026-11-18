<?php
/**
 * Prints an email as its recipient receives it (HTML), for the documentation's screenshots (screenshots.sh): DEV only
 *
 * Usage, in the dev container:
 *   php scripts/screenshots/render-email.php <template> <language>
 *   f.e. php scripts/screenshots/render-email.php users.validate-email fr
 *
 * Rendered as Core\Message\Transport\Mail does, its links pointing to the demo site.
 */

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Core\Env;
use Core\Locale;

if (!Env::isDev()) {
    fwrite(STDERR, "DEV only: \\Core\\Env::isDev() must be true" . PHP_EOL);
    exit(1);
}

$templates = ['users.validate-email', 'users.activated-account'];
[$template, $language] = [$argv[1] ?? '', $argv[2] ?? 'en'];
if (!in_array($template, $templates, true)) {
    fwrite(STDERR, "Usage: php {$argv[0]} <" . implode('|', $templates) . "> <en|fr>" . PHP_EOL);
    exit(1);
}

//--- The recipient's language
Locale::setLocale(Locale::parseHttpAcceptLanguage($language === 'fr' ? 'fr-FR' : 'en-US'));

//--- As the mail transport: the app's Twig extensions
$twig = new \Twig\Environment(new \Twig\Loader\FilesystemLoader(dirname(__DIR__, 2) . '/src/templates'));
$twig->addExtension(new \PhpMyAdmin\Twig\Extensions\I18nExtension());
$twig->addExtension(new \Core\Twig\AppExtension());
$twig->addExtension(new \Core\Twig\AssetExtension());

$site = 'https://www.smileagile.io';
echo $twig->render("emails/$template.html", [
    'email_validation_link' => "$site/views/users/account-workflow/00000000-0000-0000-0000-000000000000",
    'login_link'            => "$site/views/users/auth",
]);
