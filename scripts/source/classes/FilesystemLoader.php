<?php
/**
 * Class FilesystemLoader
 * @package Scripts
 */

declare(strict_types=1);

namespace Scripts;

use Twig\Source;
use Slim\Views\TwigExtension;

/**
 * Class FilesystemLoader
 * @package Scripts
 */
class FilesystemLoader extends \Twig\Loader\FilesystemLoader
{
    /** @inheritDoc */
    public function getSourceContext(string $name): Source
    {
        if (null === $path = $this->findTemplate($name)) {
            return new Source('', $name, '');
        }

        $content = (string) file_get_contents($path);
        $content = str_replace(self::getAllTwigExtensionFunctions(), 'currentLocale', $content);

        return new Source($content, $name, $path);
    }

    /**
     * Get all Slim/Twig functions declared in @link \Slim\Views\TwigExtension
     * @return string[]
     */
    private static function getAllTwigExtensionFunctions(): array
    {
        $twigFcts = (new TwigExtension())->getFunctions();
        $callbacks = [];
        foreach ($twigFcts as $twigFct) {
            $callbacks[] = $twigFct->getName();
        }
        return $callbacks;
    }
}